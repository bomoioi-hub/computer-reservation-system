#!/usr/bin/env bash
# Pemindai secret ringan tanpa dependensi. Dipakai oleh hook pre-push dan GitHub Actions.
# Memeriksa berkas yang dilacak Git (tracked) untuk berkas terlarang dan pola kredensial umum.
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
fail=0

# 1) Berkas yang tidak boleh pernah ada di repository publik
forbidden=$(git ls-files | grep -E '(^|/)\.env($|\.)|\.sql(\.gz)?$|(^|/)id_rsa|\.pem$|\.p12$|\.key$|storage/app/installed\.lock|storage/app/private/.+|auth\.json$' | grep -vE '^\.env\.example$|storage/app/private/\.gitignore$' || true)
if [ -n "$forbidden" ]; then
  echo "✖ Berkas terlarang dilacak Git:"; echo "$forbidden"; fail=1
fi

# 2) Pola kredensial umum pada isi berkas (kecuali vendor aset & lock file)
patterns='(AKIA[0-9A-Z]{16})|(-----BEGIN (RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----)|(ghp_[A-Za-z0-9]{36})|(github_pat_[A-Za-z0-9_]{50,})|(xox[baprs]-[A-Za-z0-9-]{10,})|(sk_live_[A-Za-z0-9]{16,})|(AIza[0-9A-Za-z_-]{35})|(SB-Mid-server-[A-Za-z0-9_-]{10,})|(Mid-server-[A-Za-z0-9_-]{10,})'
hits=$(git ls-files -z | grep -zvE '^(public/vendor/|composer\.lock$|docs/screenshots/)' | xargs -0 grep -nIE "$patterns" 2>/dev/null || true)
if [ -n "$hits" ]; then
  echo "✖ Pola kredensial terdeteksi:"; echo "$hits"; fail=1
fi

# 3) .env.example tidak boleh berisi nilai rahasia sungguhan
if git ls-files --error-unmatch .env.example >/dev/null 2>&1; then
  bad=$(grep -E '^(APP_KEY|DB_PASSWORD|MAIL_PASSWORD|AWS_SECRET_ACCESS_KEY)=.+' .env.example || true)
  if [ -n "$bad" ]; then echo "✖ .env.example berisi nilai rahasia:"; echo "$bad"; fail=1; fi
fi

if [ "$fail" -ne 0 ]; then
  echo "Pemeriksaan secret GAGAL. Hapus berkas/nilai di atas sebelum push."; exit 1
fi
echo "✔ Pemeriksaan secret lolos."
