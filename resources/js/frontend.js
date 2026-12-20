import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';

import { dropdownNav, mobileNav } from './frontend/components/nav';
import slider from './frontend/components/slider';
import tabs from './frontend/components/tabs';
import lightbox from './frontend/components/lightbox';
import donationForm from './frontend/components/donationForm';
import copyText from './frontend/components/copyText';
import storyStrip from './frontend/components/storyStrip';
import visitorsOnline from './frontend/components/visitorsOnline';
import { passwordToggle, fileInputPreview, confirmDialog, charCounter, stateSelect } from './frontend/components/forms';
import { pwaInstall, pwaUpdate, offlineGuard } from './frontend/components/pwa';

Alpine.plugin(focus);
Alpine.plugin(collapse);

Alpine.data('dropdownNav', dropdownNav);
Alpine.data('mobileNav', mobileNav);
Alpine.data('slider', slider);
Alpine.data('tabs', tabs);
Alpine.data('lightbox', lightbox);
Alpine.data('donationForm', donationForm);
Alpine.data('copyText', copyText);
Alpine.data('storyStrip', storyStrip);
Alpine.data('visitorsOnline', visitorsOnline);
Alpine.data('passwordToggle', passwordToggle);
Alpine.data('fileInputPreview', fileInputPreview);
Alpine.data('confirmDialog', confirmDialog);
Alpine.data('charCounter', charCounter);
Alpine.data('stateSelect', stateSelect);
Alpine.data('pwaInstall', pwaInstall);
Alpine.data('pwaUpdate', pwaUpdate);
Alpine.data('offlineGuard', offlineGuard);

window.Alpine = Alpine;
Alpine.start();
