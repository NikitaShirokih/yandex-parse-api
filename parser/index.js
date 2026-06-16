const puppeteer = require("puppeteer-core");
const Redis = require("ioredis");

const redis = new Redis({
  host: process.env.REDIS_HOST || "redis",
  port: 6379,
  password: process.env.REDIS_PASSWORD || "redissecret",
});

const LARAVEL_URL = process.env.LARAVEL_API || "http://reviews_app";
const INTERNAL_TOKEN = process.env.LARAVEL_INTERNAL_TOKEN || "";

console.log("Parser running on port 3001");
console.log("Worker started, listening queue: yandex-reviews-database-parse_jobs");

async function processJob(job) {
  let organization_id, yandex_url;

  try {
    ({ organization_id, yandex_url } = JSON.parse(job));
  } catch (e) {
    console.error("JSON parse error:", e.message, "| raw job:", job);
    return;
  }

  console.log(`Processing job: org_id=${organization_id}, url=${yandex_url}`);

  let browser;
  try {
    console.log("Launching Chromium...");
    browser = await puppeteer.launch({
      executablePath: "/usr/bin/chromium",
      headless: true,
      args: [
        "--no-sandbox",
        "--disable-setuid-sandbox",
        "--disable-dev-shm-usage",
        "--disable-gpu",
        "--single-process",
      ],
    });
    console.log("Chromium launched successfully");

    const page = await browser.newPage();
    await page.setUserAgent(
        "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36"
    );
    await page.goto(yandex_url, { waitUntil: "networkidle2", timeout: 30000 });
    await new Promise((r) => setTimeout(r, 3000));

    for (let i = 0; i < 5; i++) {
      await page.evaluate(() => {
        const panel = document.querySelector(".scroll__container");
        if (panel) panel.scrollTop += 800;
      });
      await new Promise((r) => setTimeout(r, 1500));
    }

    const reviews = await page.evaluate(() => {
      const items = document.querySelectorAll(".business-review-view");
      return Array.from(items).map((el) => {
        const authorEl = el.querySelector(".business-review-view__author-name");
        const author_name =
            authorEl?.innerText?.split("\n")[0]?.trim() ||
            el.querySelector(".business-review-view__author-info")?.innerText?.split("\n")[0]?.trim() ||
            "Anonymous";

        const ratingEl = el.querySelector(".business-rating-badge-view__stars");
        const rating = ratingEl ? ratingEl.querySelectorAll("._full").length : null;

        const text =
            el.querySelector(".business-review-view__body-text")?.innerText?.trim() ||
            el.querySelector(".business-review-view__body")?.innerText?.trim() ||
            null;

        const dateEl = el.querySelector(".business-review-view__date meta[itemprop='datePublished']");
        const published_at =
            dateEl?.getAttribute("content") ||
            
            null;

        return { author_name, rating, text, published_at, source: "yandex" };
      });
    });

    console.log(`Found ${reviews.length} reviews for org_id=${organization_id}`);

    if (reviews.length > 0) {
      console.log("First review sample:", JSON.stringify(reviews[0], null, 2));

      const response = await fetch(
          `${LARAVEL_URL}/api/internal/organizations/${organization_id}/reviews`,
          {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "X-Internal-Token": INTERNAL_TOKEN,
            },
            body: JSON.stringify({ reviews }),
          }
      );
      const result = await response.json();
      console.log("Laravel response:", result);
    }
  } catch (e) {
    console.error("Worker error:", e.message);
    console.error(e.stack);
  } finally {
    if (browser) await browser.close();
  }
}

async function worker() {
  while (true) {
    try {
      const result = await redis.brpop("yandex-reviews-database-parse_jobs", 5);
      if (result) {
        const [, job] = result;
        await processJob(job);
      }
    } catch (e) {
      console.error("Queue error:", e.message);
      await new Promise((r) => setTimeout(r, 2000));
    }
  }
}

worker();
