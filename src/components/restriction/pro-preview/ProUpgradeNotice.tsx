import React from "react";
import { ArrowUpRight, Crown } from "lucide-react";
import {
	getUpgradeHint,
	getUpgradeLabel,
	getUpgradeUrl,
	handleUpgradeClick,
	isProUnlicensed,
} from "../../../utils/locked-pro-options";

type Props = {
	/** Shown in free. */
	text: string;
	/** Shown in Pro without a valid license. */
	licenseText: string;
};

/**
 * The one upgrade link on a locked Pro panel; everything else on it is inert.
 */
const ProUpgradeNotice = ({ text, licenseText }: Props) => (
	<div className="contentgate-pro-notice flex items-center justify-between gap-3 flex-wrap rounded-[4px] border border-[#FED7AA] bg-[#FFFBF5] px-4 py-3 text-sm">
		<span className="flex items-center gap-2 text-[#4B5563]">
			<Crown size={14} className="text-[#ff8c39]" aria-hidden="true" />
			{isProUnlicensed() ? licenseText : text}
		</span>
		<a
			href={getUpgradeUrl()}
			target="_blank"
			rel="noopener noreferrer"
			onClick={handleUpgradeClick}
			className="contentgate-pro-notice-link flex items-center gap-1 font-medium text-primary no-underline hover:underline focus:shadow-none"
		>
			{getUpgradeLabel()}
			{!isProUnlicensed() && <ArrowUpRight size={14} aria-hidden="true" />}
			<span className="sr-only">{getUpgradeHint()}</span>
		</a>
	</div>
);

export default ProUpgradeNotice;
