# Family Hub — Android TWA `.apk` Runbook

Family Hub ships a **Trusted Web Activity (TWA)** Android wrapper (`id.web.digitizer.familyhub`) configured for `https://familyhub.digitizer.web.id`. Because the production ODROID-C2 server is ARM64 (`aarch64`) without Android SDK (`aapt2` requires `x86_64`), the `.apk` is built either via **GitHub Actions (`ubuntu-latest`)** or on any x86_64 workstation.

## 1. Create a Persistent Signing Keystore (One-Time)

Run on any PC with JDK 17+ installed (keep this keystore file backed up safely!):

```bash
keytool -genkeypair -v -keystore android.keystore -alias familyhub \
  -keyalg RSA -keysize 2048 -validity 10000 \
  -dname "CN=Family Hub, OU=Household, O=Digitizer, L=Jakarta, ST=DKI, C=ID"
```

Extract its **SHA-256 certificate fingerprint**:

```bash
keytool -list -v -keystore android.keystore -alias familyhub | grep "SHA256:"
```

## 2. Enable Full-Screen Verified TWA (Hide Chrome URL Bar)

Add your SHA-256 fingerprint to `/var/www/Family-Hub/.env` on ODROID-C2:

```env
ANDROID_TWA_PACKAGE_NAME=id.web.digitizer.familyhub
ANDROID_TWA_SHA256_FINGERPRINT=AA:BB:CC:...
```

Then clear config cache and verify:

```bash
php artisan config:clear
curl -s https://familyhub.digitizer.web.id/.well-known/assetlinks.json
```

The endpoint returns a valid Digital Asset Links JSON array matching your keystore fingerprint.

## 3. Build `.apk` via GitHub Actions

1. Encode your keystore: `base64 -w0 android.keystore`
2. Add GitHub repository secrets:
   - `ANDROID_KEYSTORE_BASE64`
   - `ANDROID_KEYSTORE_PASSWORD`
   - `ANDROID_KEY_PASSWORD`
3. Trigger **Actions → Build Android TWA APK → Run workflow**.
4. Download `family-hub-android-twa-<version>` artifact containing `app-release-signed.apk` and install on your Android phone!

## 4. Build Locally on x86_64 PC

```bash
npm install -g @bubblewrap/cli
cd twa
bubblewrap update
bubblewrap build
# Output: twa/app-release-signed.apk
```
