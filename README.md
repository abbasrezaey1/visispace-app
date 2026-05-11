# VisiSpace

VisiSpace is a **website inspector + SEO helper** built on top of the `athlon1600/php-proxy` project.

You paste a URL, VisiSpace loads the page through the proxy and provides:

- **Title / keywords / description** extraction in the top toolbar
- **Heatmap overlay** (toggle) to highlight interactive elements
- **Page source panel** (toggle) with copy + download
- **Capture** button (screenshot download)

> Note: This is a web-proxy based approach. Some highly dynamic/script-heavy sites may not render perfectly.

## Requirements

- PHP 8.1+ (tested on PHP 8.3)
- Composer
- cURL extension enabled

## Local setup

```bash
composer install
php -S 127.0.0.1:8085 -t .
```

Open `http://127.0.0.1:8085/`.

## Configuration

Edit `config.php`:

- `app_key`: required
- `url_mode`: URL encoding mode
- `plugins`: enabled plugins

### Optional: IPStack (location in footer)

Set env var (recommended, don’t commit keys):

- `IPSTACK_ACCESS_KEY`

If it is not set, the footer simply skips location lookup.

## Deploy

Upload the project to your web root (or subdirectory) and run:

```bash
composer install --no-dev --optimize-autoloader
```

## License

See `LICENSE`.
