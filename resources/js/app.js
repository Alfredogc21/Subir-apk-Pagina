import { submitOnChange } from './auto-submit';
import { trackDownload } from './download-link';
import { lockFormOnSubmit } from './upload-form';

document.querySelectorAll('[data-auto-submit]').forEach(submitOnChange);
document.querySelectorAll('[data-download]').forEach(trackDownload);
document.querySelectorAll('[data-upload-form]').forEach(lockFormOnSubmit);
