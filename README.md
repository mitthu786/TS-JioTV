<div align="center">
  <img src="app/assets/images/mark.svg" width="76" alt="TS-JioTV">
  <h1>TS-JioTV · ReBorn</h1>
  <p><strong>Live TV, seven-day catch-up and M3U playlists on your own PHP server.</strong></p>
  <p>
    <a href="LICENSE"><img alt="GPL v3" src="https://img.shields.io/badge/license-GPL%20v3-2c9d74?style=flat-square"></a>
    <a href="https://www.php.net/"><img alt="PHP 8.0 or newer" src="https://img.shields.io/badge/PHP-8.0%2B-777bb4?style=flat-square"></a>
    <img alt="HLS and DASH" src="https://img.shields.io/badge/streaming-HLS%20%2B%20DASH-ff374d?style=flat-square">
    <a href="https://tsneh.vercel.app/ts-tg"><img alt="Join the Telegram community" src="https://img.shields.io/badge/Telegram-Community-229ed9?style=flat-square"></a>
  </p>
  <p>
    <a href="#installation">Installation</a> ·
    <a href="#previews">Screenshots</a> ·
    <a href="#playlists">Playlists</a> ·
    <a href="#settings">Settings</a>
  </p>
</div>

[![Desktop home with the Star Movies banner, search, language and genre filters, and live channels](docs/screenshots/desktop-home.jpg)](docs/screenshots/desktop-home.jpg)

## 📺 Features

| Feature              | What you can do                                                                                                                      |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| **Live TV**          | Browse a dark, responsive catalog with 13 rotating banners. Pause the carousel or swipe through it on mobile.                        |
| **Search & My List** | Press `/` to search by channel, language or genre. Filter by quality and catch-up availability. Bookmarks stay in your browser.      |
| **Program guide**    | See what's on now, how much time is left and what's next. The guide uses Indian Standard Time and updates independently of playback. |
| **Catch-up TV**      | Pick a date and replay available programs from the past seven days.                                                                  |
| **JW Player**        | Watch with the original custom skin, adaptive quality, fullscreen and audio selection when the stream provides multiple tracks.      |
| **Recommendations**  | Choose from up to six related channels, ranked by genre and language.                                                                |
| **IPTV**             | Copy or download a filtered M3U playlist with channel logos, groups and catch-up links.                                              |

Playback requires a JioTV account with access to the selected channel. Listings and recommendations can include channels outside your plan.

<a id="previews"></a>

## 📸 Interface previews

### Mobile

<p align="center">
  <a href="docs/screenshots/mobile-home.jpg"><img src="docs/screenshots/mobile-home.jpg" width="31%" alt="Mobile home with the MTV banner and channel filters"></a>
  <a href="docs/screenshots/mobile-guide.jpg"><img src="docs/screenshots/mobile-guide.jpg" width="31%" alt="Zee Cinema HD program poster, remaining time and next movie"></a>
  <a href="docs/screenshots/mobile-player.jpg"><img src="docs/screenshots/mobile-player.jpg" width="31%" alt="Mobile JW Player, source selector and live schedule"></a>
</p>

### Desktop

| Now playing & up next                                                                                                            | Seven-day catch-up                                                                                                               |
| -------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| [![Star Plus HD program guide with a live progress bar](docs/screenshots/desktop-guide.jpg)](docs/screenshots/desktop-guide.jpg) | [![Discovery catch-up calendar and episode posters](docs/screenshots/desktop-catchup.jpg)](docs/screenshots/desktop-catchup.jpg) |

[![Desktop catch-up player with the live Sony Max HD guide and recommended movie channels](docs/screenshots/desktop-player.jpg)](docs/screenshots/desktop-player.jpg)

The player previews show the poster before playback. Select any screenshot to open it at full size.

<a id="installation"></a>

## 🚀 Installation

### 1. Prepare your PHP server

Use **PHP 8.0 or newer** (8.1+ recommended) with cURL, OpenSSL, DOM/XML, JSON, sessions and ctype. The app needs no Composer or npm installation. JW Player loads from its hosted library.

- **Windows or Linux** — Use [XAMPP](https://www.apachefriends.org/download.html) or an existing PHP server. For Apache, enable `mod_rewrite` and allow the included `.htaccess` rules. If a strict Apache host returns HTTP 500 before PHP runs, remove `Options -Indexes` from the root `.htaccess` (the included `index.php` guards already block directory listings in internal folders).
- **Android** — Use a local PHP server such as KSWEB with the required extensions, or open the app on a trusted LAN using the server computer's address. If `/storage/emulated/0` is read-only or cleared unexpectedly, set `TSJIO_STORAGE` and `TSJIO_SESSIONS` to persistent app-private directories.
- **Nginx, Lighttpd or LiteSpeed** — These servers ignore `.htaccess`. Copy the security (and optional rewrite) rules from [docs/nginx.conf](docs/nginx.conf) or [docs/lighttpd.conf](docs/lighttpd.conf) before signing in to block dotfiles, INI files, archives, backups, `storage/`, `app/Core/`, `app/Views/` and `app/assets/data/`. Without rewrite rules, TS-JioTV automatically uses portable `.php` links.

### 2. Install the project

From your web server's document root, clone the repository or [download the source ZIP](https://github.com/mitthu786/TS-JioTV/archive/refs/heads/main.zip) and rename the extracted folder to `TS-JioTV`.

```sh
git clone https://github.com/mitthu786/TS-JioTV.git TS-JioTV
```

On Windows with XAMPP, the home page should be at `C:\xampp\htdocs\TS-JioTV\index.php`. Keep the hidden `.htaccess` files. Give PHP write access to `storage/` and its session directory.

### Docker / Docker Compose

Run TS-JioTV with persistent storage and sessions outside the web root:

```sh
docker compose up -d --build
```

Then open [http://localhost:8080/](http://localhost:8080/). The port is bound to `127.0.0.1:8080` by default; change it to `8080:80` in [docker-compose.yml](docker-compose.yml) only on a trusted private LAN. Change `lock_password` in [config.ini](config.ini) before sharing the server.

### 3. Start watching

1. Start the server and open [TS-JioTV](http://localhost/TS-JioTV/). If your server uses port 8000, open [localhost on port 8000](http://localhost:8000/TS-JioTV/).
2. Choose **Sign in**, enter your Jio mobile number and verify the OTP.
3. Pick a channel and choose **Watch Live**, or open **Catch-up** and select a program.

### Playback options

The web player prefers DASH with Widevine on supported browsers. Use localhost or trusted HTTPS and enable protected content. When both sources are available, use **Source** below the player to switch to HLS.

PHP relays the DASH manifest and encrypted segments. The browser obtains the license directly from JioTV. If Widevine fails, the player can fall back to an available HLS stream. If JW Player cannot load, native HLS or the bundled HLS.js player handles HLS playback.

<a id="playlists"></a>

## ▶️ M3U playlists

Open the playlist icon to select all channels or only channels with catch-up. Group by genre or language, then copy the URL into an IPTV player such as TiviMate or OTT Navigator.

| Playlist                     | URL                                                                                        |
| ---------------------------- | ------------------------------------------------------------------------------------------ |
| All channels                 | [playlist.m3u](http://localhost/TS-JioTV/app/playlist.m3u)                                 |
| Hindi news with catch-up     | [Filtered M3U](http://localhost/TS-JioTV/app/playlist.m3u?lang=Hindi&genre=News&catchup=1) |
| Channels grouped by language | [Language groups](http://localhost/TS-JioTV/app/playlist.m3u?group=lang)                   |
| PHP links without rewrites   | [playlist.php?portable=1](http://localhost/TS-JioTV/app/playlist.php?portable=1)           |
| Original Apache URL          | [tsjio_playlist.m3u](http://localhost/TS-JioTV/app/tsjio_playlist.m3u)                     |

M3U exports use HLS. The web app and playlist share the automatically updated channel catalog. The server checks for updates on the first request after ten minutes. If the feed is unavailable, it uses the last successful catalog or a small offline selection. On a second device, replace `localhost` with the server's LAN address and include the correct port.

<a id="settings"></a>

## 🔐 Account, settings & proxies

Open the gear icon for [Settings](http://localhost/TS-JioTV/app/settings) or use [settings.php](http://localhost/TS-JioTV/app/settings.php). The initial settings password is **1234**.

> [!IMPORTANT]
> Change `lock_password` in [config.ini](config.ini) before enabling LAN access. Keep the quotes and avoid committing your personal password. The lock protects management actions. All permitted devices share one playback account.

```ini
[settings]
lock_password = "1234"
prefer_drm = true
proxy = true
local_proxy = ""
allow_lan = false
hostname = ""
```

| Setting         | Purpose                                                                                                                                                                                   |
| --------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `lock_password` | Change this in `config.ini`. Anyone with Settings open must unlock it again on the next request.                                                                                          |
| `prefer_drm`    | Choose Widevine first when the browser and channel support it.                                                                                                                            |
| `proxy`         | Relay HLS segments locally. Turning it off sends eligible requests directly to the CDN. Sony and DASH streams still use the relay.                                                        |
| `local_proxy`   | Optional outbound proxy for PHP, such as `http://127.0.0.1:8080` or `socks5h://127.0.0.1:1080`. Supports loopback HTTP, HTTPS, SOCKS5 and SOCKS5h proxies. Browser requests are separate. |
| `allow_lan`     | Allow devices on a trusted private network. Leave off for local use.                                                                                                                      |
| `hostname`      | Optional virtual host name without a protocol, port or path.                                                                                                                              |

Settings saves playback and network overrides in the ignored `config.local.ini` (falling back to `storage/config.local.ini` if the project root is read-only). PHP needs write access to either the project directory or storage directory to save from the interface. You can also edit the files directly.

Use Settings to refresh the session, switch accounts or sign out on all devices. The page locks after 15 minutes or when you choose **Lock now**. Five failed password attempts block that client for the rest of the ten-minute window.

<details>
<summary><strong>Project layout</strong></summary>

| Folder                          | Contents                                                       |
| ------------------------------- | -------------------------------------------------------------- |
| `app/Core/`                     | Configuration, account, catalog, guide, routes and media relay |
| `app/Views/`                    | Layout, settings, login, program guide and player templates    |
| `app/login/` and `app/catchup/` | Account and replay entry points                                |
| `app/assets/`                   | Styles, JavaScript, local banners, Manrope and HLS.js          |
| `docs/screenshots/`             | Desktop and mobile README previews                             |
| `storage/`                      | Private runtime files and the shared ten-minute channel cache  |

The original hex channel links, `ts_live_202.m3u8` and legacy relay aliases remain available with the supplied Apache rules.

</details>

<details>
<summary><strong>Storage and private hosting</strong></summary>

- Keep the server private. Avoid public reverse proxies and port forwarding. Use HTTPS on your network.
- Account data uses AES-256-GCM. The default key and encrypted account share the storage directory. Anyone with both can read the account.
- For separate storage, set `TSJIO_STORAGE` to a private writable directory outside the document root and `TSJIO_KEY` to a stable, random 64-character hexadecimal secret before signing in. Changing the key requires another sign-in.
- Set `TSJIO_SESSIONS` to use a private PHP session directory. Existing credential files in `app/assets/data/` are imported on first read and removed after a successful save. Back them up privately before upgrading if needed.

</details>

## 💡 Troubleshooting

| Symptom                  | What to check                                                                                                 |
| ------------------------ | ------------------------------------------------------------------------------------------------------------- |
| JioTV error 3012         | JioTV found no eligible plan. Check the channel in the official app using the same number.                    |
| OTP expired              | Request a new code after the 30-second cooldown. Each challenge lasts ten minutes or five attempts.           |
| Clean URL returns 404    | Check Apache rewrite rules or open [the PHP playlist](http://localhost/TS-JioTV/app/playlist.php?portable=1). |
| A long stream stops      | Relay links expire after four hours. Reopen the channel to request a fresh link.                              |
| Catalog shows saved data | Check the server's connection, TLS trust store, proxy settings and PHP error log.                             |

## 💬 Community & support

[Telegram community](https://tsneh.vercel.app/ts-tg) · [Email support](mailto:techiesneh@protonmail.com) · [Report an issue](https://github.com/mitthu786/TS-JioTV/issues) · [Star history](https://www.star-history.com/#mitthu786/TS-JioTV&Date)

Please remove phone numbers, credentials, cookies, session files and signed playback links from reports.

<div align="center">
  <strong>© 2021–2026 Techie Sneh · SnehTV</strong><br>
  <a href="LICENSE">GNU GPL v3</a> · <a href="app/assets/vendor/">Third-party notices</a>
</div>
