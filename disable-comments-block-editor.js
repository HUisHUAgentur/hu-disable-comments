"use strict";

wp.domReady(function () {
	if (wp.blocks) {
		wp.blocks.unregisterBlockType("core/latest-comments");
        wp.blocks.unregisterBlockType("core/post-comments-form");
        wp.blocks.unregisterBlockType("core/comments");
	}
});
