// Draws images/header.png and images/demo.gif. Needs Playwright and ffmpeg.
// Usage: node tools/listing/render.js [<folder for the single frames>]
const fs = require('fs');
const os = require('os');
const path = require('path');
const { execFileSync } = require('child_process');
const { pathToFileURL } = require('url');
const { chromium } = require(process.env.PLAYWRIGHT || 'playwright');

const here = __dirname;
const root = path.join(here, '../..');
const frames = process.argv[2] || fs.mkdtempSync(path.join(os.tmpdir(), 'ef-frames-'));
const url = (file) => pathToFileURL(path.join(here, file)).href;

(async () => {
	fs.mkdirSync(frames, { recursive: true });
	const browser = await chromium.launch();
	const header = await browser.newPage({ viewport: { width: 1200, height: 320 }, deviceScaleFactor: 2 });
	await header.goto(url('header.html'), { waitUntil: 'networkidle' });
	await header.screenshot({ path: path.join(root, 'images/header.png') });

	const page = await browser.newPage({ viewport: { width: 1200, height: 720 } });
	await page.goto(url('demo.html'));
	const read = (file) => JSON.parse(fs.readFileSync(path.join(root, 'snippets', file), 'utf8'));
	const snippets = { ...read('php-files.json'), ...read('php.json') };
	const list = await page.evaluate((s) => timeline(s), snippets);
	const concat = [];
	for (const [i, { ms, state }] of list.entries()) {
		await page.evaluate((s) => show(s), state);
		await page.evaluate(() => Promise.all([...document.images].map((img) => img.decode())));
		const name = `frame-${String(i).padStart(3, '0')}.png`;
		await page.screenshot({ path: path.join(frames, name) });
		concat.push(`file '${name}'`, `duration ${ms / 1000}`);
	}
	// The demuxer drops the last duration unless the file is named once more.
	concat.push(concat[concat.length - 2]);
	fs.writeFileSync(path.join(frames, 'list.txt'), concat.join('\n'));
	await browser.close();
	execFileSync('ffmpeg', ['-loglevel', 'error', '-y', '-f', 'concat', '-i', path.join(frames, 'list.txt'),
		'-vf', 'split[a][b];[a]palettegen=stats_mode=full[p];[b][p]paletteuse=dither=none:diff_mode=rectangle',
		'-fps_mode', 'vfr', '-loop', '0', path.join(root, 'images/demo.gif')]);
	console.log(`${list.length} frames in ${frames}`);
})();
