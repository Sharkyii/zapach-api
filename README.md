# Zapach International - PHP Backend API

A lightweight PHP backend for Zapach International website, designed for shared hosting deployment (Apache + PHP).

## Folder Structure

```
api-php/
├── .htaccess              # Apache URL rewriting
├── .env.example           # Environment variables template
├── config.php             # Configuration loader
├── index.php              # Main router
├── endpoints/
│   ├── chatbot.php        # POST /api/chatbot - AI Chatbot
│   ├── inquiry.php        # POST /api/inquiry - Product Inquiries
│   └── products.php       # GET /api/products - Product Listing
└── utils/
    ├── google-sheets.php  # Google Sheets CSV parser
    └── response.php       # JSON response helpers
```

## API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/chatbot` | POST | AI chatbot (Groq API) |
| `/api/inquiry` | POST | Product inquiry/complaint (Brevo + Sheets) |
| `/api/products` | GET | Product listing (Google Sheets CSV) |
| `/api/health` | GET | Health check |

## Deployment on Shared Hosting

### 1. Upload Files

Upload the entire `api-php/` folder to your hosting. Common locations:

- **Subdomain**: `public_html/api/` → `api.zapachinternational.com`
- **Subfolder**: `public_html/zapach-api/` → `zapachinternational.com/zapach-api/`

### 2. Configure Environment

Copy `.env.example` to `.env` and fill in your values:

```bash
cp .env.example .env
```

Edit `.env`:

```env
GROQ_API_KEY=your_groq_api_key
GOOGLE_SHEET_ID=your_sheet_id
GOOGLE_APPS_SCRIPT_URL=your_apps_script_url
BREVO_API_KEY=your_brevo_api_key
COMPANY_EMAIL=info@zapachinternational.com
BASE_URL=https://api.zapachinternational.com
```

### 3. Verify Apache Requirements

Ensure your hosting has:

- **PHP 7.4+** (PHP 8.x recommended)
- **cURL extension** enabled
- **mod_rewrite** enabled

### 4. Update Frontend

Update your Next.js frontend's environment variable to point to the PHP backend:

```env
NEXT_PUBLIC_BASE_URL=https://api.zapachinternational.com
```

## Local Testing

Start a local PHP server:

```powershell
cd api-php
php -S localhost:8080
```

Test endpoints:

```powershell
# Health check
curl http://localhost:8080/api/health

# Products
curl "http://localhost:8080/api/products?category=essential-oils"

# Chatbot
curl -X POST http://localhost:8080/api/chatbot `
  -H "Content-Type: application/json" `
  -d '{"message": "Hello", "history": []}'

# Inquiry
curl -X POST http://localhost:8080/api/inquiry `
  -H "Content-Type: application/json" `
  -d '{"category":"Essential Oils","productName":"Test","quantity":1,"scale":"kg","email":"test@test.com"}'
```

## External Services Required

1. **Groq AI** - API key for chatbot ([console.groq.com](https://console.groq.com))
2. **Google Sheets** - Public sheet with product data
3. **Google Apps Script** - Deployed web app for saving inquiries
4. **Brevo** - API key for transactional emails ([brevo.com](https://brevo.com))

## Security Notes

- `.env` file is protected via `.htaccess` (not accessible via web)
- `config.php` is also protected
- Enable HTTPS on your hosting for production
- Consider adding rate limiting for production use

## Troubleshooting

### 500 Internal Server Error
- Check PHP error logs
- Verify `.htaccess` is supported (mod_rewrite)
- Ensure PHP cURL extension is enabled

### CORS Errors
- Verify `Access-Control-Allow-Origin` header is set
- Check `.htaccess` CORS headers

### API Not Responding
- Test with `/api/health` endpoint first
- Check if environment variables are loaded correctly
