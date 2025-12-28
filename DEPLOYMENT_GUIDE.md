# Zapach International - Shared Hosting Deployment Guide

## Quick Checklist

- [ ] Create `.env` file with your API keys
- [ ] Upload `api-php/` folder via cPanel/FTP
- [ ] Test with browser: `https://yourdomain.com/api/`
- [ ] Update frontend to use new API URL

---

## Step 1: Create Your `.env` File

In the `api-php/` folder, create a file named `.env` (no extension):

```env
# Copy these values from your Next.js .env file

GROQ_API_KEY=your_groq_api_key_here
GOOGLE_SHEET_ID=your_google_sheet_id_here
GOOGLE_APPS_SCRIPT_URL=your_google_apps_script_url_here
BREVO_API_KEY=your_brevo_api_key_here
COMPANY_EMAIL=info@zapachinternational.com
BASE_URL=https://yourdomain.com/api
```

**To find your values:**
1. Open your Next.js `.env` file
2. Copy the values for each key above
3. `GOOGLE_SHEET_ID` = same as `NEXT_PUBLIC_GOOGLE_SHEET_ID`
4. `BASE_URL` = your PHP API URL after deployment

---

## Step 2: Upload to Shared Hosting

### Option A: cPanel File Manager

1. Login to your hosting cPanel
2. Go to **File Manager**
3. Navigate to `public_html/`
4. Create folder: `api/` (or your preferred name)
5. Upload all files from `api-php/` into this folder
6. Make sure `.htaccess` is uploaded (show hidden files in File Manager)

### Option B: FTP Upload

1. Connect to your hosting via FTP (FileZilla, etc.)
   - Host: `ftp.yourdomain.com`
   - User/Pass: from your hosting provider
2. Navigate to `public_html/`
3. Create `api/` folder
4. Upload contents of `api-php/` into it

### Folder structure on server:
```
public_html/
└── api/
    ├── .htaccess
    ├── .env           ← Your API keys (create this!)
    ├── config.php
    ├── index.php
    ├── endpoints/
    │   ├── chatbot.php
    │   ├── inquiry.php
    │   └── products.php
    └── utils/
        ├── google-sheets.php
        └── response.php
```

---

## Step 3: Test Your API

After uploading, test in browser:

1. **Health Check:**
   ```
   https://yourdomain.com/api/
   ```
   Expected: `{"status":"ok","message":"Zapach International API"...}`

2. **Products Test:**
   ```
   https://yourdomain.com/api/products?category=essential-oils
   ```
   Expected: JSON array of products

---

## Step 4: Update Frontend

### For Vercel/Netlify Deployment

Add environment variable in your hosting dashboard:
```
NEXT_PUBLIC_BASE_URL=https://yourdomain.com/api
```

### For Static Export

Update in your Next.js project before building.

---

## Troubleshooting

### 500 Internal Server Error
- Check if `.htaccess` was uploaded
- Verify mod_rewrite is enabled (contact hosting provider)

### 403 Forbidden
- Check file permissions: folders should be 755, files 644

### API Returns HTML Instead of JSON
- `.htaccess` may not be working
- Add this to cPanel → "Select PHP Version" → Enable mod_rewrite

### CORS Errors
- Already handled in config.php
- If issues persist, contact hosting to enable CORS headers

---

## Hosting Provider Quick Notes

### Hostinger
- Auto-enables mod_rewrite
- PHP 8.x supported
- Upload to `public_html/api/`

### GoDaddy
- Enable mod_rewrite in cPanel
- May need to select PHP version 8.x

### Bluehost
- Works out of the box
- Upload via File Manager

### Namecheap
- Enable mod_rewrite in Hosting → Apache Modules
- Use Stellar hosting for best PHP support
