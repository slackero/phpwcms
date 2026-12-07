# SWFObject 2.2

Vendored copy of SWFObject 2.2, used only by the legacy Flash branches of
content parts 9 (multimedia) and 25 (media fallback). Flash Player is end of
life since 2020; keep this file only while old content still references it.

- Source: <https://ajax.googleapis.com/ajax/libs/swfobject/2.2/swfobject.js>
- Official release: <https://github.com/swfobject/swfobject/tree/2.2>
- License: MIT (see the header in `swfobject.js`)
- SHA-384: the pin lives in `initSwfObject()` in `include/inc_front/js.inc.php`

`initSwfObject()` loads this local copy. If the file is removed, the loader
falls back to the same Google CDN URL with the pinned hash. Editing this file
does not affect a local load; the SRI hash applies to the CDN fallback only.
