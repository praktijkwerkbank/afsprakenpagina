# 07. Putting the calendar on your own site

Your booking page has its own address, for example `https://yoursite.com/afspraak/` or `https://booking.yoursite.com/`. There are three ways to connect it to your site. Start with the first: it always works.

## 1. A button or link (works everywhere)
Put a button "Book an appointment" on your site that links to the address of your booking page. To open one appointment type directly, add `?s=` and the name of the type, for example `https://yoursite.com/afspraak/?s=intro`.

## 2. The calendar inside your page, on a site where you can add code (WordPress and custom sites)
Paste this line where the calendar should appear. In WordPress, use the "Custom HTML" block.

```html
<script src="https://yoursite.com/afspraak/insluiten.js" async></script>
```

The calendar appears in that spot, without its own header and background, and grows with its content. Options:
- `data-soort="intro"` opens that appointment type directly.
- `data-titel="Book an appointment"` is the name a screen reader reads out.

## 3. The calendar inside your page on Wix, Squarespace or Jimdo
These builders do not allow your own script on the page, but they do allow a frame. Choose "Embed HTML" or "Embed a site" in your builder (in Wix: Add, Embed, "Embed a site") and use the address with `?in=1` added:

```
https://booking.yoursite.com/?in=1
```

If your builder asks for code, paste:

```html
<iframe src="https://booking.yoursite.com/?in=1" title="Book an appointment" style="width:100%;height:900px;border:0"></iframe>
```

Here the frame does not grow by itself. Make it tall enough in your builder (about 900 pixels, 1100 on a phone) and check on your phone that everything fits. If it does not look right, use option 1.

## Good to know
- The link in the confirmation email (reschedule or cancel) always opens the booking page on its own address. That is how it should be.
- Your address must start with `https://`, otherwise a secure site will not show the frame.
- An empty box? Open the address with `?in=1` on its own in your browser. If it works there, your builder is blocking the frame. Use option 1.
