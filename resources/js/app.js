import '../css/components/user-ui-refresh.css';
import '../css/theme/cute.css';
import '../css/theme/cute-forms.css';
import '../css/theme/cute-delight.css';
import '@fontsource/nunito/latin-400.css';
import '@fontsource/nunito/latin-600.css';
import '@fontsource/nunito/latin-700.css';
import '@fontsource/nunito/latin-800.css';
import '@fontsource/fredoka/latin-500.css';
import '@fontsource/fredoka/latin-600.css';
import '@fontsource/fredoka/latin-700.css';
import './calendar';
import './habit-form';
import './forms';
import { initializeTaskBulkActions } from './task-bulk-actions';
import { initializeDelight } from './delight';
import { initializeMotion } from './motion';
import { initializeNetworkUi } from './network';
import { initializeNavigation } from './nav';
import { initializeOfflineOutbox } from './offline-outbox';
import { initializePasswordUi } from './password';
import { initializePrivacyUi } from './privacy';
import { initializePwa } from './pwa';
import { initializeSearchPalette } from './search-palette';
import { initializeReceiptScan } from './receipt/receipt-scan-ui';
import { initializeSharedActions } from './shared-actions';
import { initializeThemePreview } from './settings-theme';
import { initializeToastQueue } from './toast';

import './components';

const initializeApplicationUi = () => {
    initializeNavigation();
    initializeTaskBulkActions();
    initializeMotion();
    initializeDelight();
    initializeNetworkUi();
    initializeOfflineOutbox();
    initializeToastQueue();
    initializePasswordUi();
    initializePrivacyUi();
    initializeSearchPalette();
    initializePwa();
    initializeReceiptScan();
    initializeSharedActions();
    initializeThemePreview();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeApplicationUi, { once: true });
} else {
    initializeApplicationUi();
}
