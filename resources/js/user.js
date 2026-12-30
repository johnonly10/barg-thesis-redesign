import './app';
import { initCopyButtons } from '@/components/copy';
import { initCountdowns } from '@/components/countdown';
import { initPasswordToggles } from '@/components/password-toggle';
import { initResponsiveTables } from '@/components/responsive-tables';
import { initStickyAction } from '@/components/sticky-action';
import { initSubmitOnce } from '@/components/submit-once';
import { initAnalytics } from '@/modules/analytics';
import { initCart } from '@/modules/cart';
import { initQuickView } from '@/modules/quick-view';
import { initSiteHeader } from '@/modules/site-header';
import { initSiteSearch } from '@/modules/site-search';
import { initWishlist } from '@/modules/wishlist';

// Lets the views link to these pictures with Vite::asset().
import.meta.glob('../images/**');

initSiteHeader();
initSiteSearch();
initCart();
initQuickView();
initWishlist();
initCountdowns();
initCopyButtons();
initStickyAction();
initPasswordToggles();
initResponsiveTables();
initSubmitOnce();
initAnalytics();
