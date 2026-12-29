import { initGalleries } from '@/components/gallery';
import { initProductForm } from '@/modules/product-form';
import { page } from '@/utils/page-data';

initGalleries();
initProductForm(document.querySelector('.product [data-product-form]'));

if (page.incompleteProfile !== null) {
    window.Swal.fire({
        title: 'Incomplete Profile',
        text: page.incompleteProfile,
        icon: 'warning',
        confirmButtonText: 'Complete Profile',
    }).then(({ isConfirmed }) => {
        if (isConfirmed) window.location.href = page.profileUrl;
    });
}
