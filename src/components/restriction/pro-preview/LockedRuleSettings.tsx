import React, { useId } from "react";
import { __ } from "@wordpress/i18n";
import { Switch } from "../../ui/Switch";
import { Button } from "../../ui/Button";
import ProUpgradeNotice from "./ProUpgradeNotice";

/**
 * Free edition's rule Settings tab: Pro's fields, shown but disabled.
 */
const LockedRuleSettings = () => {
	// One radio group per rule card; a shared name would let cards uncheck each other.
	const radioName = `contentgate-locked-message-${useId()}`;

	return (
		<div className="contentgate-rule-settings-panel contentgate-locked-pro-settings flex flex-col gap-6">
			<ProUpgradeNotice
				text={__(
					"Rule settings are available in ContentGate Pro.",
					"contentgate",
				)}
				licenseText={__(
					"Activate your ContentGate Pro license to use rule settings.",
					"contentgate",
				)}
			/>
			<fieldset
				disabled
				aria-disabled="true"
				className="flex flex-col gap-6 border-0 p-0 m-0 min-w-0 opacity-60 cursor-not-allowed"
			>
				<div className="contentgate-label-input-pair flex gap-6 items-start md:items-center flex-col md:flex-row">
					<span className="contentgate-target-content-label text-sm font-medium max-w-full md:max-w-[300px] w-full">
						{__("Action", "contentgate")}
					</span>
					<select
						className="contentgate-action-type-select contentgate-condition-value-input !text-sm !min-h-[38px] !max-w-full w-full md:w-auto flex-1 text-black-450 !border-border"
						defaultValue="message"
					>
						<option value="message">
							{__("Show Message", "contentgate")}
						</option>
						<option value="redirect">{__("Redirect", "contentgate")}</option>
						<option value="local_page">
							{__("Redirect to a Local Page", "contentgate")}
						</option>
						<option value="cta_blur">
							{__("Blur Content + CTA", "contentgate")}
						</option>
					</select>
				</div>

				<div className="contentgate-label-input-pair flex gap-6 items-start flex-col md:flex-row">
					<span className="contentgate-target-content-label text-sm font-medium max-w-[300px] w-full mt-2">
						{__("Restriction Message", "contentgate")}
					</span>
					<div className="flex gap-3 flex-wrap">
						<label className="flex items-center gap-2 border border-border rounded-[4px] px-4 py-2 text-sm">
							<input type="radio" name={radioName} defaultChecked />
							{__("Use global restriction message", "contentgate")}
						</label>
						<label className="flex items-center gap-2 border border-border rounded-[4px] px-4 py-2 text-sm">
							<input type="radio" name={radioName} />
							{__("Custom message", "contentgate")}
						</label>
					</div>
				</div>

				<div className="contentgate-label-input-pair flex items-center gap-6">
					<span className="contentgate-target-content-label text-sm font-medium max-w-[300px] w-full">
						{__("Advanced Logic", "contentgate")}
					</span>
					<Switch checked={false} disabled />
				</div>

				<div className="flex gap-3">
					<Button type="button" disabled className="rounded-[4px] px-3 font-medium">
						{__("Save Settings", "contentgate")}
					</Button>
				</div>
			</fieldset>
		</div>
	);
};

export default LockedRuleSettings;
