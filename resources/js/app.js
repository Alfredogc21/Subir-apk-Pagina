import { lockFormOnSubmit } from './upload-form';

document.querySelectorAll('[data-upload-form]').forEach(lockFormOnSubmit);
