import React, { useState } from "react";
import { ChevronDown, ChevronUp, GripVertical } from "lucide-react";
import { __ } from "@wordpress/i18n";
import { Tooltip, TooltipContent, TooltipTrigger } from "../../ui/Tooltip";
import RestrictionHeader from "./RestrictionHeader";
import { Rule } from "../../../types";
import RuleTabContent from "../rules/RuleTabContent";
import { isProAccess } from "../../../utils/localized-data";
import { SettingsTabContent } from "../../../ProComponents";
import LockedRuleSettings from "../pro-preview/LockedRuleSettings";

type Props = {
	id: string | number;
	rule: Rule;
	handleRuleStatusUpdate?: (ruleId: number, enabled: boolean) => void;
	handleRuleUpdate?: (updatedRule: Rule) => void;
	handleRuleDelete?: (ruleId: number) => void;
	handleRuleDuplicate?: () => void;
};

const RestrictionCard = ({
	id,
	rule,
	handleRuleStatusUpdate,
	handleRuleUpdate,
	handleRuleDelete,
	handleRuleDuplicate,
}: Props) => {
	const [isSaving, setIsSaving] = useState(false);
	const [open, setOpen] = useState(true);
	const [tab, setTab] = useState("rule");
	const [isToggling, setIsToggling] = useState(false);

	return (
		<div
			className="bg-white rounded-lg"
			key={id}
			style={
				open
					? { boxShadow: "0 6px 24px 0 rgba(78, 96, 233, 0.10)" }
					: undefined
			}
		>
			<div
				className={`flex items-center justify-between cursor-pointer select-none ${isProAccess() ? "pl-[30px]" : "pl-1"} pr-6 py-[18px]`}
				onClick={(e) => {
					const tag = (e.target as HTMLElement).tagName.toLowerCase();
					if (
						(e.target as HTMLElement).closest(
							".contentgate-no-toggle",
						)
					) {
						return;
					}
					setOpen((prev) => !prev);
				}}
			>
				{/* Free shows Pro's drag handle, locked: rule order is a Pro feature. */}
				{!isProAccess() && (
					<Tooltip>
						<TooltipTrigger asChild>
							<span
								aria-disabled="true"
								className="contentgate-no-toggle contentgate-locked-drag-handle flex items-center justify-center w-[26px] flex-shrink-0 cursor-not-allowed"
							>
								<GripVertical
									size={18}
									className="text-gray-300"
									aria-hidden="true"
								/>
								<span className="sr-only">
									{__(
										"Reorder rules (Pro feature)",
										"contentgate",
									)}
								</span>
							</span>
						</TooltipTrigger>
						<TooltipContent className="z-[9999]" side="top">
							<p>
								{__(
									"Drag to reorder rules with ContentGate Pro",
									"contentgate",
								)}
							</p>
						</TooltipContent>
					</Tooltip>
				)}
				<RestrictionHeader
					tab={tab}
					setTab={setTab}
					rule={rule}
					onRuleStatusUpdate={handleRuleStatusUpdate}
					onRuleUpdate={handleRuleUpdate}
					isToggling={isToggling}
					setIsToggling={setIsToggling}
					onRuleDelete={handleRuleDelete}
					onRuleDuplicate={handleRuleDuplicate}
				/>
				<span className="ml-2">
					{open ? (
						<ChevronUp size={20} className="text-primary" />
					) : (
						<ChevronDown size={20} className="text-black-450" />
					)}
				</span>
			</div>
			{open && (
				<div className="border-t p-[30px]">
					{tab === "rule" && (
						<RuleTabContent
							rule={rule}
							onRuleUpdate={handleRuleUpdate}
							isToggling={isToggling}
						/>
					)}
					{tab === "settings" && !isProAccess() && (
						<LockedRuleSettings />
					)}
					{tab === "settings" &&
						isProAccess() &&
						(SettingsTabContent ? (
							<SettingsTabContent
								rule={rule}
								onRuleUpdate={handleRuleUpdate}
								onGoBack={() => setTab("rule")}
								isToggling={isToggling}
								onSavingChange={setIsSaving}
							/>
						) : null)}
				</div>
			)}
		</div>
	);
};

export default RestrictionCard;
