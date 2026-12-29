import './app';
import { initAdminSearch } from '@/modules/admin-search';
import { initAdminShell } from '@/modules/admin-shell';
import { initPasswordToggles } from '@/components/password-toggle';
import { initResponsiveTables } from '@/components/responsive-tables';
import { initRowLinks } from '@/components/row-links';
import { initSubmitOnce } from '@/components/submit-once';

initAdminShell();
initAdminSearch();
initPasswordToggles();
initResponsiveTables();
initRowLinks();
initSubmitOnce();
