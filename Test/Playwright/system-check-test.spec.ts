import {test, expect} from '@loki/test';
import config, {invalidConfig, themes, withTheme} from './config/config';
import {execFileSync} from 'node:child_process';
import {AdminLogin, SystemCheckPage, configureWithTheme} from './helpers/admin-objects';

test.describe('LokiCheckout_CoreAdminhtml system check', () => {
    for (const theme of themes) {
        test(`shows all system checks (${theme.name})`, async ({page}) => {
            await configureWithTheme(page, withTheme(config, theme));
            await new AdminLogin(page).login();

            const systemCheckPage = new SystemCheckPage(page);
            await systemCheckPage.open();

            const headers = systemCheckPage.getTable().locator('thead th');
            await expect(headers).toHaveCount(3);
            await expect(headers.nth(0)).toContainText('System Check');
            await expect(headers.nth(1)).toContainText('Value');
            await expect(headers.nth(2)).toContainText('Recommendation');

            for (const label of [
                'LokiCheckout_Core',
                'LokiCheckout_DevTools',
                'Loki_Debugger',
                'general/store_information/country_id',
                'general/store_information/merchant_vat_number',
                'customer/address/street_lines',
                'csp/mode/storefront_checkout_index_index/report_only',
            ]) {
                // Modules may be listed both as dev module and as module dependency
                await expect(systemCheckPage.getRow(label)).not.toHaveCount(0);
            }
        });

        test(`marks valid values as notice (${theme.name})`, async ({page}) => {
            await configureWithTheme(page, withTheme(config, theme));
            await new AdminLogin(page).login();

            const systemCheckPage = new SystemCheckPage(page);
            await systemCheckPage.open();

            const streetLines = systemCheckPage.getValue('customer/address/street_lines');
            await expect(streetLines).toHaveText('3');
            await expect(streetLines).toHaveClass(/system-check-notice/);

            const vatNumber = systemCheckPage.getValue('general/store_information/merchant_vat_number');
            await expect(vatNumber).toHaveText('NL123456789B01');
            await expect(vatNumber).toHaveClass(/system-check-notice/);

            const countryId = systemCheckPage.getValue('general/store_information/country_id');
            await expect(countryId).toHaveText('NL');
            await expect(countryId).toHaveClass(/system-check-notice/);
        });

        test(`marks invalid values as error (${theme.name})`, async ({page}) => {
            await configureWithTheme(page, withTheme(invalidConfig, theme));
            await new AdminLogin(page).login();

            const systemCheckPage = new SystemCheckPage(page);
            await systemCheckPage.open();

            const countryId = systemCheckPage.getValue('general/store_information/country_id');
            await expect(countryId).toHaveClass(/system-check-error/);
            await expect(systemCheckPage.getRow('general/store_information/country_id'))
                .toContainText('Make sure to enter a valid country for this store');

            const vatNumber = systemCheckPage.getValue('general/store_information/merchant_vat_number');
            await expect(vatNumber).toHaveClass(/system-check-error/);
            await expect(systemCheckPage.getRow('general/store_information/merchant_vat_number'))
                .toContainText('Make sure to enter a valid VAT number');

            const streetLines = systemCheckPage.getValue('customer/address/street_lines');
            await expect(streetLines).toHaveClass(/system-check-notice/);
        });

        test(`marks CSP report-only mode as warning (${theme.name})`, async ({page}) => {
            const label = 'csp/mode/storefront_checkout_index_index/report_only';

            await configureWithTheme(page, withTheme(config, theme));
            await new AdminLogin(page).login();

            const systemCheckPage = new SystemCheckPage(page);
            const root = process.env.MAGENTO_ROOT || '/tmp/magento';
            const container = process.env.PHP_CONTAINER;
            const fixture = (...args: string[]) => {
                const script = 'vendor/loki-checkout/magento2-core-adminhtml/Test/Playwright/helpers/csp-mode.php';
                return container
                    ? execFileSync('docker', ['exec', '-u', 'root', '-w', root, container, 'php', script, ...args], {encoding: 'utf8'})
                    : execFileSync('php', [script, ...args], {cwd: root, encoding: 'utf8'});
            };
            const original = JSON.parse(fixture());
            try {
                fixture('1');
                await systemCheckPage.open();
                await expect(systemCheckPage.getValue(label)).toHaveText('1');
                await expect(systemCheckPage.getValue(label)).toHaveClass(/system-check-warning/);
                await expect(systemCheckPage.getRow(label)).toContainText('CSP Strict Mode');

                fixture('0');
                await systemCheckPage.open();
                await expect(systemCheckPage.getValue(label)).toHaveText('0');
                await expect(systemCheckPage.getValue(label)).toHaveClass(/system-check-notice/);
            } finally {
                fixture(original ?? '--delete');
            }
        });

        test(`lists the dependencies of Loki modules (${theme.name})`, async ({page}) => {
            await configureWithTheme(page, withTheme(config, theme));
            await new AdminLogin(page).login();

            const systemCheckPage = new SystemCheckPage(page);
            await systemCheckPage.open();

            const checkoutRow = systemCheckPage.getRow('Magento_Checkout');
            await expect(checkoutRow).toHaveCount(1);
            await expect(checkoutRow.locator('.system-check')).toHaveText('Enabled');
            await expect(checkoutRow.locator('.system-check')).toHaveClass(/system-check-notice/);
            await expect(checkoutRow).toContainText('The following modules depend on module Magento_Checkout to be enabled');
            await expect(checkoutRow).toContainText('LokiCheckout_Core');
        });

        test(`lists the developer modules (${theme.name})`, async ({page}) => {
            await configureWithTheme(page, withTheme(config, theme));
            await new AdminLogin(page).login();

            const systemCheckPage = new SystemCheckPage(page);
            await systemCheckPage.open();

            for (const devModule of ['LokiCheckout_DevTools', 'Loki_Debugger', 'LokiCheckout_FunctionalTests']) {
                const row = systemCheckPage.getRow(devModule)
                    .filter({hasText: 'This module should only be enabled in the Developer Mode'});
                await expect(row).toHaveCount(1);
                await expect(row.locator('.system-check')).toHaveText(/^\s*(Enabled|Disabled)\s*$/);
                await expect(row.locator('.system-check')).toHaveClass(/system-check-(notice|error)/);
            }
        });

        test(`links address lines to the customer configuration (${theme.name})`, async ({page}) => {
            await configureWithTheme(page, withTheme(config, theme));
            await new AdminLogin(page).login();

            const systemCheckPage = new SystemCheckPage(page);
            await systemCheckPage.open();

            const link = systemCheckPage.getRow('customer/address/street_lines').locator('a');
            await expect(link).toHaveAttribute('href', /section\/customer\/.*#customer_address$/);

            await link.click();
            await expect(page).toHaveURL(/section\/customer/);
            await expect(page.locator('#customer_address-head')).toBeVisible();
        });
    }
});
