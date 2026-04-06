import { __ } from "@wordpress/i18n";
import React from "react";

const WholeSiteDisplay = () => {
	return (
		<span className="contentgate-whole-site-text text-sm ">
			{__("Whole Site", "contentgate")}
		</span>
	);
};

export default WholeSiteDisplay;
