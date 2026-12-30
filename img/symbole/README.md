# Backend symbol icons

These SVGs are 1:1 pixel reproductions of the GIF icons that shipped up to
phpwcms 1.12.12. Each file keeps its historical name, canvas size and colours;
it is built from one flat `<rect>` per horizontal pixel run, so rendering at
the native size is identical to the replaced GIF and uses only fully
transparent or fully opaque pixels (no anti-aliasing).

The artwork is based on the FamFamFam Silk icon set by Mark James
(<http://www.famfamfam.com/lab/icons/silk/>), which phpwcms has used for these
backend symbols for years. The file names and sizes are the phpwcms legacy
ones, so code only ever changed the extension from `.gif` to `.svg`.

Do not replace these files with third-party vector recreations. If an icon
needs to change, redraw it at the legacy canvas size and keep the pixel grid.
