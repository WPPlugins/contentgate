import React from "react";
import { __ } from "@wordpress/i18n";
import { Switch } from "../../ui/Switch";
import ProUpgradeNotice from "./ProUpgradeNotice";

const INPUT_CLASS =
	"contentgate-input w-full !border-border !min-h-[38px] mt-1";

type FieldProps = {
	label: string;
	placeholder: string;
	type?: string;
};

const Field = ({ label, placeholder, type = "text" }: FieldProps) => (
	<label className="contentgate-label-container block flex-1">
		<span className="contentgate-target-content-label text-sm font-medium">
			{label}
		</span>
		<input type={type} placeholder={placeholder} className={INPUT_CLASS} />
	</label>
);

/**
 * Free edition's CTA Blur settings tab: Pro's form, shown but disabled.
 */
const LockedCtaBlurSettings = () => (
	<>
		<h6 className="text-[16px] font-semibold pb-4 border-b border-border">
			{__("CTA Blur Settings", "contentgate")}
		</h6>
		<ProUpgradeNotice
			text={__(
				"Blur restricted content behind a call-to-action with ContentGate Pro.",
				"contentgate",
			)}
			licenseText={__(
				"Activate your ContentGate Pro license to use CTA Blur.",
				"contentgate",
			)}
		/>
		<fieldset
			disabled
			aria-disabled="true"
			className="contentgate-cta-settings-wrapper contentgate-locked-pro-settings flex flex-col gap-3 border-0 p-0 m-0 min-w-0 opacity-60 cursor-not-allowed"
		>
			<Field
				label={__("Heading", "contentgate")}
				placeholder={__("e.g. Members only", "contentgate")}
			/>
			<Field
				label={__("Sub-text", "contentgate")}
				placeholder={__(
					"e.g. Subscribe to read this article.",
					"contentgate",
				)}
			/>
			<div className="flex justify-between gap-4">
				<Field
					label={__("Button Label", "contentgate")}
					placeholder={__("e.g. Subscribe now", "contentgate")}
				/>
				<Field
					label={__("Button URL", "contentgate")}
					placeholder="https://"
					type="url"
				/>
			</div>
			<div className="flex justify-between gap-4">
				<Field
					label={__("Secondary Button Label", "contentgate")}
					placeholder={__("e.g. Subscribe now", "contentgate")}
				/>
				<Field
					label={__("Secondary Button URL", "contentgate")}
					placeholder="https://"
					type="url"
				/>
			</div>
			<label className="contentgate-label-container block">
				<span className="contentgate-target-content-label text-sm font-medium">
					{__("Overlay Style", "contentgate")}
				</span>
				<select
					defaultValue="fade_white_card"
					className="contentgate-select !border-border !min-h-[38px] w-full !max-w-full mt-1"
				>
					<option value="fade_white_card">
						{__("Fade to white + card", "contentgate")}
					</option>
					<option value="frosted_glass">
						{__("Frosted glass full", "contentgate")}
					</option>
					<option value="dark_tint_card">
						{__("Dark tint + card", "contentgate")}
					</option>
				</select>
			</label>
			<div className="flex items-center gap-3 mt-2">
				<Switch checked={false} disabled />
				<span className="text-sm font-medium">
					{__("Show teaser before restriction", "contentgate")}
				</span>
			</div>
		</fieldset>
	</>
);

export default LockedCtaBlurSettings;
