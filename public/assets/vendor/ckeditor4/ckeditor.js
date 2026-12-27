/*
 * CKEditor is gone. 7.x add-on pages still load this path and call CKEDITOR.replace(),
 * so the call does nothing and the plain textarea stays.
 */
window.CKEDITOR = { replace: function () {} };
