import { __ } from "@wordpress/i18n";
import React from "react";
import { Info } from "lucide-react";
import { Tooltip, TooltipContent, TooltipTrigger } from "../../ui/Tooltip";
import { Switch } from "../../ui/Switch";

type Props = {
	usageTracking: boolean;
	setUsageTracking: (enabled: boolean) => void;
};

/**
 * Settings → General → Advanced: the usage data opt-in, saved with Save Changes.
 */
const AdvancedSettings = ({ usageTracking, setUsageTracking }: Props) => (
	<>
		<h6 className="text-[16px] font-semibold pb-4 border-b border-border ">
			{__("Advanced", "contentgate")}
		</h6>
		<div className="contentgate-label-input-pair contentgate-usage-tracking flex gap-6 items-start flex-col md1:flex-row">
			<label className="contentgate-label-container flex items-center gap-2 max-w-full md:max-w-[300px] w-full">
				<span className="contentgate-target-content-label text-sm font-medium">
					{__("Usage Data", "contentgate")}
				</span>
				<Tooltip>
					<TooltipTrigger>
						<Info size={14} />
					</TooltipTrigger>
					<TooltipContent className="z-[9999] max-w-[320px]" side="bottom">
						<p>
							{__(
								"Sent about once a day: your site address, WordPress version and language, active theme and plugins, and how many rules you use and which features they rely on. No post content or visitor data is collected.",
								"contentgate",
							)}
						</p>
					</TooltipContent>
				</Tooltip>
			</label>
			<div className="contentgate-input-container flex-1 w-full md:w-auto flex flex-col items-start gap-2">
				<Switch
					id="contentgate-usage-tracking"
					checked={usageTracking}
					onCheckedChange={setUsageTracking}
				/>
				<label
					htmlFor="contentgate-usage-tracking"
					className="text-sm text-[#6B7280] leading-5"
				>
					{__(
						"Help improve ContentGate by sharing usage data with ThemeGrill and seeing an occasional feedback survey. No post content or visitor data is collected.",
						"contentgate",
					)}
				</label>
			</div>
		</div>
	</>
);

export default AdvancedSettings;
