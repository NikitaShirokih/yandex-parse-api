const puppeteer = require("puppeteer-core");
const fs = require("fs");

(async () => {
  const url = process.argv[2];
  if (!url) { console.log("Usage: node debug.js <url>"); process.exit(1); }

  console.log("Opening:", url);
  const browser = await puppeteer.launch({
    executablePath: "/usr/bin/chromium",
    headless: true,
    args: ["--no-sandbox", "--disable-setuid-sandbox", "--disable-dev-shm-usage"],
  });

  const page = await browser.newPage();
  await page.setUserAgent("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36");

  try {
    await page.goto(url, { waitUntil: "networkidle2", timeout: 30000 });
    await new Promise(r => setTimeout(r, 3000));

    const title = await page.title();
    console.log("Page title:", title);

    const html = await page.content();
    fs.writeFileSync("/app/debug.html", html);
    console.log("HTML saved to /app/debug.html (" + html.length + " bytes)");

    // Ищем любые классы связанные с отзывами
    const classes = await page.evaluate(() => {
      const all = document.querySelectorAll("[class]");
      const found = new Set();
      all.forEach(el => {
        el.className.split(" ").forEach(c => {
          if (c.match(/review|rating|star|comment/i)) found.add(c);
        });
      });
      return [...found].slice(0, 30);
    });
    console.log("Review-related classes found:", classes);

  } catch(e) {
    console.error("Error:", e.message);
    const html = await page.content().catch(() => "");
    if (html) fs.writeFileSync("/app/debug.html", html);
  }

  await browser.close();
})();
