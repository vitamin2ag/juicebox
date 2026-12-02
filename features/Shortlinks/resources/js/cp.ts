import ShortlinkQrCode from './fieldtypes/ShortlinkQrCode.vue';
import Index from './pages/Index.vue';

Statamic.booting(() => {
    Statamic.$components.register('shortlink_qr_code-fieldtype', ShortlinkQrCode);
    Statamic.$inertia.register('shortlinks::Index', Index);
});
