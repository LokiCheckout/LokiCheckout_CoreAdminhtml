import {test, expect} from '@loki/test';
import config, {themes, withTheme} from './config/config';
import {AdminLogin, ModuleOverviewConfigPage, ModuleOverviewPage, configureWithTheme} from './helpers/admin-objects';

test.describe('LokiCheckout_CoreAdminhtml configuration', () => {
    for (const theme of themes) {
        test(`shows the Module Overview settings (${theme.name})`, async ({page}) => {
            await configureWithTheme(page, withTheme(config, theme));
            await new AdminLogin(page).login();

            const configPage = new ModuleOverviewConfigPage(page);
            await configPage.open();

            await expect(configPage.getRow('show_registered')).toContainText('Show Registration');
            await expect(configPage.getRow('major_version_check')).toContainText('Notify About New Major Versions');
            await expect(configPage.getField('show_registered')).toHaveValue('0');
            await expect(configPage.getField('major_version_check').locator('option')).toHaveText(['Yes', 'No']);
        });

        test(`enables the registration column via the configuration (${theme.name})`, async ({page}) => {
            await configureWithTheme(page, withTheme(config, theme));
            await new AdminLogin(page).login();

            const configPage = new ModuleOverviewConfigPage(page);
            await configPage.open();
            await configPage.setValue('show_registered', '1');
            await configPage.save();
            await configPage.expandGroup();
            await expect(configPage.getField('show_registered')).toHaveValue('1');

            const moduleOverviewPage = new ModuleOverviewPage(page);
            await moduleOverviewPage.open();
            await expect(moduleOverviewPage.getHeader('LokiCheckout registered')).toHaveCount(1);

            await configureWithTheme(page, withTheme(config, theme));
            await moduleOverviewPage.open();
            await expect(moduleOverviewPage.getHeader('LokiCheckout registered')).toHaveCount(0);
        });
    }
});
