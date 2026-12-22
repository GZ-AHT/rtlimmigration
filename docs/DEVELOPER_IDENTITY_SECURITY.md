# Private Developer Identity Signature System

## Overview

This application implements a private, CLI-only **Developer Identity Signature System** using:

- **Authenticated Encryption:** `AES-256-GCM` via Laravel's `Illuminate\Encryption\Encrypter` (`App\Support\Security\DeveloperIdentityService`).
- **Digital Ownership Signature:** `Ed25519` detached signatures via PHP's `libsodium` (`sodium_crypto_sign_detached` / `sodium_crypto_sign_verify_detached`).
- **Zero Public Surface:** No HTTP routes, controllers, Inertia shared props, Blade views, Vue components, JS bundles, or source maps reference or expose the identity, keys, or verification status.

---

## Setup (Outside Git)

1. **Generate keys** (run locally, never commit output):

    ```bash
    php artisan developer-identity:keygen
    ```

    This outputs:
    - `DEVELOPER_IDENTITY_KEY=base64:...` (32-byte AES-256-GCM key)
    - `DEVELOPER_SIGNING_PUBLIC_KEY=base64:...` (32-byte Ed25519 public verification key)
    - An **offline** 64-byte Ed25519 private signing key (store in your password manager / HSM; **do not** place it in `.env` on the server).

2. **Add server verification keys to `.env`** (never committed):

    ```env
    DEVELOPER_IDENTITY_KEY=base64:...
    DEVELOPER_SIGNING_PUBLIC_KEY=base64:...
    ```

3. **Sign and encrypt the identity** (writes to untracked `storage/app/private/developer-identity.enc` with `0600` permissions, or use `--stdout` for `DEVELOPER_IDENTITY_PAYLOAD`):

    ```bash
    php artisan developer-identity:seal --name="Your Name" --id="DEV-001" --key-id="v1"
    ```

4. **Verify privately** (confirms validity without printing `developer_name`, `developer_id`, or `ownership_signature`):
    ```bash
    php artisan developer-identity:verify
    ```
    To inspect decrypted fields in a private terminal session only:
    ```bash
    php artisan developer-identity:verify --reveal
    ```

---

## Key Rotation & Recovery

### 1. Rotating the AES-256-GCM Encryption Key (Zero Downtime)

Because the Ed25519 ownership signature is inside the encrypted envelope, you can rotate the AES-256-GCM encryption key **without** needing the offline Ed25519 private signing key:

1. Generate a new AES-256-GCM key and re-encrypt the stored payload:
    ```bash
    php artisan developer-identity:rotate
    ```
2. During transition on multi-instance deployments, set the old key in `DEVELOPER_IDENTITY_PREVIOUS_KEYS` (comma-separated) and the new key in `DEVELOPER_IDENTITY_KEY` in `.env`.
3. Once all instances use the new encrypted payload, remove the old key from `DEVELOPER_IDENTITY_PREVIOUS_KEYS` and run:
    ```bash
    php artisan developer-identity:verify
    ```

### 2. Rotating or Recovering the Ed25519 Signing Keypair

If the offline Ed25519 private signing key is lost or compromised, or you are issuing a new key version (`v2`):

1. Run `php artisan developer-identity:keygen` to generate a new Ed25519 keypair.
2. Re-sign and encrypt the identity using the new private key and `--key-id="v2"`:
    ```bash
    php artisan developer-identity:seal --name="Your Name" --id="DEV-001" --key-id="v2"
    ```
3. Update `DEVELOPER_SIGNING_PUBLIC_KEY` (and `DEVELOPER_IDENTITY_KEY` if rotated) in the server `.env`.
4. Run `php artisan developer-identity:verify`.

### 3. Recovery if `storage/app/private/developer-identity.enc` is Lost

- Re-run `php artisan developer-identity:seal` using your offline Ed25519 private signing key and the server's `DEVELOPER_IDENTITY_KEY`, or store the encrypted string in `DEVELOPER_IDENTITY_PAYLOAD` inside your secrets manager / `.env`.

---

## Security Report: Protections & Threat-Model Limits

### What IS Protected

1. **Confidentiality & Tamper Resistance at Rest:** The developer identity (`developer_name`, `developer_id`, `ownership_signature`) is encrypted with `AES-256-GCM` (AEAD) using a dedicated `DEVELOPER_IDENTITY_KEY` separate from `APP_KEY`. Any modification to the ciphertext or authentication tag fails decryption.
2. **Non-Repudiation / Forgery Resistance (Without Private Key):** Even if someone obtains `DEVELOPER_IDENTITY_KEY` and decrypts the envelope, they cannot forge or alter `developer_name`, `developer_id`, `issued_at`, or `key_id` without the offline Ed25519 private signing key—`sodium_crypto_sign_verify_detached()` will reject any modification.
3. **Zero Frontend & Public Route Exposure:** There are no HTTP endpoints, Inertia props, Blade views, Vue components, or JS bundle references to the identity or keys. Vite production source maps are explicitly disabled (`build.sourcemap: false`).
4. **Private Verification:** `php artisan developer-identity:verify` verifies both the AES-256-GCM envelope and Ed25519 signature while outputting only verification status, `key_id`, and `issued_at` by default.
5. **Clean Git & Build Hygiene:** `.gitignore` excludes `.env`, `/storage/app/private/developer-identity.enc`, `/storage/app/private/*.key`, `*.pem`, and `*.map`.

### What CANNOT Be Guaranteed Against Full Source-Code + Server Access

If an adversary has **full root/shell access to the production server AND full source-code access**:

1. **Runtime Secret Access:** They can read `.env` (`DEVELOPER_IDENTITY_KEY`, `DEVELOPER_SIGNING_PUBLIC_KEY`) and `storage/app/private/developer-identity.enc` directly from the server filesystem or process memory, and decrypt the identity.
2. **Code Modification:** With write access to the server's PHP files, they can remove, bypass, or replace `DeveloperIdentityService`, `config/developer_identity.php`, or the public key `DEVELOPER_SIGNING_PUBLIC_KEY` with their own keypair.
3. **Code Ownership Proof:** No cryptographic signature stored inside a mutable server filesystem can prevent a server administrator with root access from deleting or replacing the verification code or keys. True offline proof of authorship relies on keeping the **Ed25519 private signing key strictly offline** (outside the server) and/or keeping signed Git commits/releases under your offline key.
