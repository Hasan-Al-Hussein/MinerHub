# Code Review: `updatePool` and `avatar`

## Original code

```php
public function updatePool(Request $request, $minerId) {
    $miner = Miner::find($minerId);
    $miner->pool_url = $request->pool_url;
    $miner->worker = $request->worker;
    $miner->save();
    return back();
}

public function avatar(Request $request) {
    $file = $request->file('avatar');
    $file->move(public_path('uploads'), $file->getClientOriginalName());
    return back();
}
```

Severity: **Critical** (exploitable for takeover or code execution), **High**, **Medium**, **Low**.
"Confirmed" means the defect is visible in the snippet itself. "Not shown" means it depends on routes or middleware we were not given.

## `updatePool`: issues

| # | Issue | Severity | Status | Why it matters |
|---|---|---|---|---|
| U1 | **No ownership check (IDOR).** No owner check ties `$minerId` to the current user. | High | Confirmed | A user can change another customer's stored pool configuration. A connected miner could then be redirected if the system applied that configuration to hardware. |
| U2 | **Missing record not handled.** `find()` returns `null`; `$miner->pool_url = ...` then throws `Error: Attempt to assign property on null`. | Medium | Confirmed | Unhandled 500 instead of 404; error pages may leak stack traces if `APP_DEBUG` is on. |
| U3 | **Unauthorized worker modification.** The endpoint also overwrites `worker` from the request, which is outside the scope of a "change pool URL" action. | High | Confirmed | A caller can change stored worker identity through an endpoint intended only for pool updates. A missing `worker` is assigned `null` and could trigger a database error. MinerHub uses `worker_name` for this field. |
| U4 | **No validation of `pool_url`.** The method assigns unvalidated input, including `null`, unsupported schemes, credentials or excessively long values. | High | Confirmed | The requirement allows only valid `stratum+tcp://` / `stratum+ssl://` URLs. Invalid data makes the stored settings unusable. `null` can erase the value or trigger a database error. Rendering unsafe values without appropriate escaping or URL validation could also cause stored XSS. |
| U5 | **No audit log.** | High | Confirmed | The requirement says every successful change must record user, time, old URL, new URL and request IP. The old value is never read or kept. |
| U6 | **No transaction / consistency.** | Medium | Confirmed (once auditing is added) | The update and the audit insert must commit together, or a change can exist without a record (or vice versa). The previous URL must be read under a row lock where supported, or under transaction rules that detect and handle competing writes. |
| U7 | **No rate limiting.** | Medium | Not shown (no throttle in code; route middleware not given) | Required by the spec; also limits automated abuse of U1. |
| U8 | **Authentication not visible.** | High if missing | Not shown | Without `auth` middleware on the route, unauthenticated callers could change any stored miner configuration. |
| U9 | **CSRF.** | High if missing | Not shown | Safe only if the route is in the `web` group (which verifies CSRF tokens) and not excluded. In `api.php` with session auth, it would be forgeable. |
| U10 | **No user feedback; `back()` depends on the `Referer` header.** | Low | Confirmed | No success/error message. Without a Referer, Laravel consults the session’s previous URL before its fallback. |
| U11 | `$minerId` is untyped and route model binding is not used. | Low | Confirmed | Not an injection risk (`find()` is parameterised), but binding resolves the record or returns a 404. Authorization still requires an explicit policy check. |

**Not a defect:** SQL injection. `Miner::find($minerId)` uses bound parameters. Mass assignment is also not present (attributes are assigned individually); the real problem is U3, which is accepting a field the action should not touch.

## `avatar`: issues

| # | Issue | Severity | Status | Why it matters |
|---|---|---|---|---|
| A1 | **Stored in the public web root** (`public/uploads`). | Critical if executable | Confirmed placement | Combined with A2/A3, `shell.php` is uploaded and then requested at `/uploads/shell.php`: potential **remote code execution** if the server routes uploaded files to a PHP handler. |
| A2 | **No validation at all**: type, content, size, dimensions. | Critical | Confirmed | Any file is accepted: PHP, `.phtml`, `.html`, `.svg`, archives, multi-GB files (subject to infrastructure limits such as `upload_max_filesize`, `post_max_size`, and the web server's body-size limit). |
| A3 | **Client-controlled filename** (`getClientOriginalName()`). | Critical | Confirmed | The attacker chooses the extension (`.php`, `.phtml`, `shell.php.jpg` on misconfigured servers) and can upload `.htaccess` (Apache) to enable execution. Path traversal is largely mitigated, because Symfony's `move()` strips directory components, but that is incidental, not a control. |
| A4 | **File collisions / overwrite.** | High | Confirmed | Two users uploading `avatar.jpg` overwrite each other; an attacker can replace another user's picture or an existing file in `uploads/` by reusing its name. |
| A5 | **Stored XSS / content sniffing.** | High | Confirmed | `.html` or `.svg` files in `public/uploads` are served from the app's origin with an active content type, so scripts run with the victim's session. |
| A6 | **Null file not handled.** If no file is sent, `$file` is `null` and `->move()` throws. Failed uploads (`isValid() === false`) and `FileException` from `move()` are also unhandled. | Medium | Confirmed | 500 errors instead of validation feedback. |
| A7 | **No re-encoding.** | Medium | Confirmed | Polyglot images (valid JPEG + PHP payload) and EXIF metadata (GPS location) are kept as uploaded. |
| A8 | **Upload not linked to the user; old avatar never deleted.** | Medium | Confirmed (functional) | The user record never learns which file is theirs; orphaned files accumulate. |
| A9 | **No authorization / rate limiting on upload, uncontrolled serving.** | Medium | Partly not shown | Files are served by the web server to anyone with the URL; nothing limits upload volume. |

## Corrected implementation

The corrected code is the code in this repository. Condensed:

### Routes (`routes/web.php`)

```php
Route::middleware('auth')->group(function () {        // web group => session + CSRF
    Route::patch('/miners/{miner}/pool', [MinerController::class, 'updatePool'])
        ->middleware('throttle:pool-updates')->name('miners.pool.update');

    Route::get('/profile/avatar', [ProfileController::class, 'showAvatar'])->name('profile.avatar.show');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
        ->middleware('throttle:avatar-uploads')->name('profile.avatar.update');
});
```

### Rate limiters (`AppServiceProvider::boot`)

```php
RateLimiter::for('pool-updates', fn (Request $r) => Limit::perMinute(5)->by('pool|'.$r->user()?->id));
RateLimiter::for('avatar-uploads', fn (Request $r) => Limit::perMinute(10)->by('avatar|'.$r->user()?->id));
```

### Policy (`app/Policies/MinerPolicy.php`, auto-discovered)

```php
public function update(User $user, Miner $miner): Response
{
    return $miner->user()->is($user) ? Response::allow() : Response::denyAsNotFound();
}
```

### Form request (`app/Http/Requests/UpdatePoolRequest.php`)

```php
public function authorize(): Response
{
    return Gate::inspect('update', $this->route('miner'));   // 404 for non-owners, before validation
}

public function rules(): array
{
    return ['pool_url' => ['required', new StratumUrl]];   // worker is deliberately NOT accepted
}
```

`App\Rules\StratumUrl` requires the exact `stratum+tcp://` or `stratum+ssl://` prefix, a valid DNS hostname, IPv4 address or bracketed IPv6 address, and a decimal port 1–65535. It rejects credentials, paths including a trailing slash, queries, fragments, and whitespace inside the URL.

### Controller: pool update

[The corrected `updatePool` implementation](app/Http/Controllers/MinerController.php) uses only the validated URL. It re-reads the row in the transaction and writes the new value and audit entry together. An unchanged URL produces no audit entry. On engines that support row locks, `lockForUpdate()` protects the read and write. SQLite ignores it, so the transaction retries recognized contention up to three attempts and responds with HTTP 409 if contention persists.

Route model binding handles a missing miner. The form request calls the ownership policy before validation. Worker changes are outside this endpoint's contract.

### Controller: avatar

The [corrected controller](app/Http/Controllers/ProfileController.php) validates and serves images. The [storage action](app/Actions/StoreAvatar.php) implements decoding, JPEG encoding, and replacement.

```php
public function updateAvatar(Request $request, StoreAvatar $storeAvatar): RedirectResponse
{
    $request->validate(['avatar' => [
        'required', 'file', 'max:2048',
        'mimetypes:image/jpeg,image/png,image/webp',          // finfo content sniffing, server-side
        'extensions:jpg,jpeg,png,webp',
        'dimensions:min_width=64,min_height=64,max_width=3000,max_height=3000',
    ]]);

    $storeAvatar($request->user(), $request->file('avatar'));

    return back()->with('status', 'Profile picture updated.');
}

// StoreAvatar: decode with GD (reject if undecodable), crop, re-encode to a new JPEG,
// store as avatars/<uuid>.jpg on the private "local" disk. Check encoding and write success
// before saving the new path and deleting the previous file.

public function showAvatar(Request $request): BinaryFileResponse
{
    $path = $request->user()->avatar_path;                   // only the caller's own avatar
    abort_unless($path && Storage::disk('local')->exists($path), 404);

    return response()->file(Storage::disk('local')->path($path), [
        'Content-Type' => 'image/jpeg',
        'X-Content-Type-Options' => 'nosniff',
        'Content-Security-Policy' => "default-src 'none'",
        'Cache-Control' => 'private, max-age=300',
    ]);
}
```

### Supporting configuration

- `PoolChange` has no `updated_at`. Model events block updates and deletes on individual instances, and foreign keys restrict deletion of referenced records. Bulk operations and direct SQL bypass the model events.
- `Miner` fillable excludes `user_id`; miners are created via `$request->user()->miners()->create(...)`.
- Nginx passes only `index.php` to PHP-FPM and returns 404 for any other `.php` (defence in depth; see README).
- Set `APP_DEBUG=false` in production to suppress detailed exception pages. Configure trusted proxies when deploying behind a load balancer so `$request->ip()` reflects the client IP.

### Tests covering these findings

`tests/Feature/MinerManagementTest.php`: IDOR (U1), worker/owner tampering (U3), invalid URLs (U4), audit correctness (U5), atomicity (U6), rate limit (U7), guests (U8). `tests/Feature/PoolUpdateConcurrencyTest.php` covers retry and persistent SQLite contention (U6).
`tests/Feature/AvatarUploadTest.php`: PHP renamed to `.jpg` (A1-A3), polyglot JPEG neutralised (A7), SVG/GIF/oversize rejected (A2, A5), generated name + private storage (A3, A4), owner-only serving (A9), and preservation of the previous picture when the replacement write fails.
