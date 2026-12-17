import { readdir, readFile, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { build, transform } from 'esbuild';
import postcss from 'postcss';
import selectorParser from 'postcss-selector-parser';

const root = process.cwd();
const cssDirectory = resolve(root, 'public/assets/customer/css');
const cssFiles = [
    'bootstrap.min.css',
    'style.css',
    'customer-responsive.css',
    'customer-modern.css',
];

const css = (await Promise.all(
    cssFiles.map((file) => readFile(resolve(cssDirectory, file), 'utf8')),
)).join('\n');

async function readSourceFiles(directory) {
    const entries = await readdir(directory, { withFileTypes: true });
    const files = [];

    for (const entry of entries) {
        const path = resolve(directory, entry.name);

        if (entry.isDirectory()) {
            files.push(...await readSourceFiles(path));
        } else if (/\.(?:blade\.php|php|html?|[cm]?js)$/i.test(entry.name)) {
            files.push(path);
        }
    }

    return files;
}

const sourceRoots = [
    'resources/views',
    'resources/js',
    'app',
    'routes',
];
const sourceFiles = (await Promise.all(
    sourceRoots.map((directory) => readSourceFiles(resolve(root, directory))),
)).flat();
const bootstrapSource = resolve(root, 'node_modules/bootstrap/js/src');
const bootstrapComponents = ['alert.js', 'collapse.js', 'dropdown.js', 'toast.js', 'base-component.js'];
sourceFiles.push(
    resolve(root, 'public/assets/customer/js/main.js'),
    resolve(root, 'scripts/customer-bootstrap.js'),
    ...bootstrapComponents.map((file) => resolve(bootstrapSource, file)),
    ...await readSourceFiles(resolve(bootstrapSource, 'dom')),
    ...await readSourceFiles(resolve(bootstrapSource, 'util')),
);
async function buildCssBundle(outputName, sources, pageSpecific = false) {
    const candidateNames = new Set();

    for (const sourceFile of sources) {
        const source = await readFile(sourceFile, 'utf8');
        const normalizedSourcePath = sourceFile.replaceAll('\\', '/');
        const bootstrapSourcePrefix = `${root.replaceAll('\\', '/')}/node_modules/bootstrap/js/src/`;
        const isBootstrapSource = normalizedSourcePath.startsWith(bootstrapSourcePrefix);

        const addNames = (value) => {
            for (const match of value.matchAll(/[A-Za-z_][A-Za-z0-9_-]*/g)) {
                candidateNames.add(match[0]);
            }
        };

        if (!pageSpecific || isBootstrapSource) {
            // The shared stylesheet needs classes from every customer route.
            // Bootstrap's component sources list classes toggled at runtime.
            addNames(source);
            continue;
        }

        // For the home stylesheet, keep markup classes and runtime states only.
        for (const match of source.matchAll(/\bclass(?:Name)?\s*=\s*(["'`])([\s\S]*?)\1/g)) {
            addNames(match[2]);
        }
        for (const match of source.matchAll(/@class\s*\(([\s\S]*?)\)/g)) {
            addNames(match[1]);
        }
        for (const match of source.matchAll(/\b[\w$]*class[\w$]*\s*(?:=|=>)\s*(["'`])([\s\S]*?)\1/gi)) {
            addNames(match[2]);
        }

        // Bootstrap and customer JS add these classes after the initial render.
        for (const match of source.matchAll(/\bclassList\.(?:add|remove|toggle|contains)\s*\(([^)]*)\)/g)) {
            addNames(match[1]);
        }
        for (const match of source.matchAll(/\b(?:querySelector|querySelectorAll|closest)\s*\(\s*(["'`])([\s\S]*?)\1/g)) {
            for (const classMatch of match[2].matchAll(/\.([A-Za-z_][A-Za-z0-9_-]*)/g)) {
                if (candidateNames.has(classMatch[1])) {
                    candidateNames.add(classMatch[1]);
                }
            }
        }
    }

    if (pageSpecific) {
        candidateNames.add('qs-page-home');
        for (const stateClass of ['active', 'collapsed', 'collapsing', 'disabled', 'fade', 'show']) {
            candidateNames.add(stateClass);
        }
    }

    const customerStyles = postcss.parse(css);
    let removedSelectorCount = 0;

    customerStyles.walkRules((rule) => {
        const selectors = selectorParser((selectorList) => {
            selectorList.each((selector) => {
                let hasUnreferencedClass = false;

                selector.walkClasses((classSelector) => {
                    if (!candidateNames.has(classSelector.value)) {
                        hasUnreferencedClass = true;
                    }
                });

                if (hasUnreferencedClass) {
                    selector.remove();
                    removedSelectorCount++;
                }
            });
        }).processSync(rule.selector);

        if (selectors.trim()) {
            rule.selector = selectors;
        } else {
            rule.remove();
        }
    });

    const optimizedCss = await transform(customerStyles.toString(), {
        loader: 'css',
        minify: true,
        legalComments: 'eof',
    });

    await writeFile(resolve(cssDirectory, outputName), optimizedCss.code);

    return removedSelectorCount;
}

const globalCssRemoved = await buildCssBundle('customer.bundle.min.css', sourceFiles);
const homeTemplateFiles = [
    'resources/views/customer/index.blade.php',
    'resources/views/customer/layouts/master.blade.php',
    'resources/views/customer/layouts/__header.blade.php',
    'resources/views/customer/layouts/__navbar.blade.php',
    'resources/views/customer/layouts/__footer.blade.php',
    'app/Http/Controllers/IndexController.php',
    'app/Support/ItemImage.php',
    'app/Support/ItemOptions.php',
    'routes/app.php',
    'public/assets/customer/js/main.js',
    'scripts/customer-bootstrap.js',
    ...bootstrapComponents.map((file) => `node_modules/bootstrap/js/src/${file}`),
];
const homeSourceFiles = (await Promise.all(
    homeTemplateFiles.map((file) => resolve(root, file)),
));
homeSourceFiles.push(
    ...await readSourceFiles(resolve(bootstrapSource, 'dom')),
    ...await readSourceFiles(resolve(bootstrapSource, 'util')),
);
const homeCssRemoved = await buildCssBundle('customer.home.min.css', homeSourceFiles, true);

const javascriptPath = resolve(root, 'public/assets/customer/js/main.js');
const javascript = await readFile(javascriptPath, 'utf8');
const optimizedJavascript = await transform(javascript, {
    loader: 'js',
    minify: true,
    legalComments: 'eof',
    target: 'es2020',
});

const bootstrapBundle = await build({
    entryPoints: [resolve(root, 'scripts/customer-bootstrap.js')],
    bundle: true,
    minify: true,
    write: false,
    format: 'iife',
    platform: 'browser',
    target: 'es2020',
    legalComments: 'eof',
});

await writeFile(
    resolve(root, 'public/assets/customer/js/main.min.js'),
    `${bootstrapBundle.outputFiles[0].text}\n${optimizedJavascript.code}`,
);

console.log(`Customer CSS/JavaScript optimized; removed ${globalCssRemoved} global and ${homeCssRemoved} home-only CSS selector groups.`);
