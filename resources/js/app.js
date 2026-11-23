import { submitOnChange } from './auto-submit';
import { lockFormOnSubmit } from './upload-form';

document.querySelectorAll('[data-auto-submit]').forEach(submitOnChange);
document.querySelectorAll('[data-upload-form]').forEach(lockFormOnSubmit);
