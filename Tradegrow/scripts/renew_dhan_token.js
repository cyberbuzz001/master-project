const crypto = require('crypto');
const fs = require('fs');
const path = require('path');

function generateDhanTOTP(base32Secret, offsetSeconds = 0) {
  const cleanSecret = (base32Secret || '').toUpperCase().replace(/[\s=]/g, '');
  const base32Chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  let bits = '';
  for (let i = 0; i < cleanSecret.length; i++) {
    const val = base32Chars.indexOf(cleanSecret[i]);
    if (val === -1) continue;
    bits += val.toString(2).padStart(5, '0');
  }
  const bytes = [];
  for (let i = 0; i + 8 <= bits.length; i += 8) {
    bytes.push(parseInt(bits.substring(i, i + 8), 2));
  }
  const key = Buffer.from(bytes);
  const epoch = Math.floor(Date.now() / 1000) + offsetSeconds;
  const timeStep = Math.floor(epoch / 30);
  const timeBuffer = Buffer.alloc(8);
  timeBuffer.writeBigInt64BE(BigInt(timeStep));
  const hmac = crypto.createHmac('sha1', key).update(timeBuffer).digest();
  const offset = hmac[hmac.length - 1] & 0x0f;
  const binary = ((hmac[offset] & 0x7f) << 24) | ((hmac[offset + 1] & 0xff) << 16) | ((hmac[offset + 2] & 0xff) << 8) | (hmac[offset + 3] & 0xff);
  return (binary % 1000000).toString().padStart(6, '0');
}

async function main() {
  const envPath = path.resolve(__dirname, '../.env.production');
  if (!fs.existsSync(envPath)) {
    console.error('Cannot find .env.production at', envPath);
    process.exit(1);
  }

  let envContent = fs.readFileSync(envPath, 'utf-8');
  const getEnv = (k) => {
    const m = envContent.match(new RegExp(`^${k}=(.*)$`, 'm'));
    return m ? m[1].trim() : '';
  };

  const clientId = getEnv('DHAN_CLIENT_ID') || '1113019677';
  const pin = getEnv('DHAN_PIN') || '969120';
  const totpSecret = getEnv('DHAN_TOTP_SECRET') || '2GAX5SSZM6XOUCU44TEHL5CJEFFOKP3A';

  const offsets = [0, -30, 30, -60, 60];
  let success = false;

  for (const offset of offsets) {
    try {
      const totp = generateDhanTOTP(totpSecret, offset);
      const url = `https://auth.dhan.co/app/generateAccessToken?dhanClientId=${encodeURIComponent(clientId)}&pin=${encodeURIComponent(pin)}&totp=${encodeURIComponent(totp)}`;
      console.log(`[DhanRenew] Attempting token generation for ${clientId} (TOTP: ${totp}, offset: ${offset}s)...`);

      const resp = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }
      });
      const data = await resp.json();

      if (resp.ok && data.accessToken) {
        console.log(`[DhanRenew] 🎉 Success! Client: ${data.dhanClientName || clientId}, Expiry: ${data.expiryTime}`);

        // Update .env.production
        envContent = envContent.replace(/^DHAN_ACCESS_TOKEN=.*$/m, `DHAN_ACCESS_TOKEN=${data.accessToken}`);
        envContent = envContent.replace(/^DHAN_DISABLED=.*$/m, 'DHAN_DISABLED=false');
        fs.writeFileSync(envPath, envContent, 'utf-8');
        console.log('[DhanRenew] ✅ Updated DHAN_ACCESS_TOKEN & set DHAN_DISABLED=false in .env.production');

        success = true;
        break;
      } else {
        console.warn(`[DhanRenew] Offset ${offset}s attempt result:`, data.errorMessage || data.message || data);
      }
    } catch (err) {
      console.error(`[DhanRenew] Error at offset ${offset}s:`, err.message);
    }
  }

  if (!success) {
    console.error('[DhanRenew] ❌ All token generation attempts failed.');
    process.exit(1);
  }
}

main();
