import React, { useState } from "react";
import { Rule } from "../../../types";
import {
	Dialog,
	DialogClose,
	DialogContent,
	DialogDescription,
	DialogFooter,
	DialogHeader,
	DialogTitle,
} from "../../ui/Dialog";
import { CirclePlus, CopyPlus } from "lucide-react";
import { __ } from "@wordpress/i18n";
import { Button } from "../../ui/Button";
import { duplicateRule } from "../../../api/restriction.api";
import { toast } from "sonner";
import { errorToast, successToast } from "../ToastNotice";

type Props = {
	rule: Rule;
	open: boolean;
	onOpenChange: (open: boolean) => void;
	onDuplicateSuccess?: () => void;
};

const DuplicateRuleDialog = ({
	rule,
	open,
	onOpenChange,
	onDuplicateSuccess,
}: Props) => {
	const [isDuplicating, setIsDuplicating] = useState(false);

	const handleDuplicate = async () => {
		if (!rule || !rule.id) {
			return;
		}

		setIsDuplicating(true);

		try {
			const response = await duplicateRule(rule.id);
			if (response.success) {
				successToast(
					__("Success!", "contentgate"),
					response.message ||
						__("Rule duplicated successfully", "contentgate"),
				);
				onOpenChange(false);
				if (onDuplicateSuccess) {
					onDuplicateSuccess();
				}
			} else {
				errorToast(
					__("Error!", "contentgate"),
					response.message ||
						__("Failed to duplicate rule", "contentgate"),
				);
			}
		} catch (error) {
			errorToast(
				__("Error!", "contentgate"),
				(error as Error).message ||
					__("An error occurred", "contentgate"),
			);
		} finally {
			setIsDuplicating(false);
		}
	};

	return (
		<Dialog open={open} onOpenChange={onOpenChange}>
			<DialogContent className="p-0 gap-5">
				<DialogHeader>
					<DialogTitle className="flex items-center px-5 py-[18px] border-b border-border">
						<CopyPlus
							className="inline mr-2 text-primary"
							size={18}
						/>
						{__("Duplicate Content Rule", "contentgate")}
					</DialogTitle>
				</DialogHeader>
				<p className="contentgate-modal-message px-5 text-sm">
					{__(
						"Are you sure you want to duplicate this rule? A copy will be created with the same settings.",
						"contentgate",
					)}
				</p>
				<DialogFooter className="bg-[#f4f4f4] mx-0 rounded-md">
					<DialogClose asChild className="flex-1 ">
						<Button
							type="button"
							size="lg"
							className="bg-white text-gray-600  py-[10px] sm:py-5  contentgate-no-toggle rounded-[4px]"
							disabled={isDuplicating}
						>
							{__("Cancel", "contentgate")}
						</Button>
					</DialogClose>
					<Button
						type="button"
						className="flex-1  py-[10px] sm:py-5  contentgate-no-toggle rounded-[4px]"
						size="lg"
						onClick={handleDuplicate}
						disabled={isDuplicating}
					>
						{isDuplicating
							? __("Duplicating...", "contentgate")
							: __("Duplicate", "contentgate")}
					</Button>
				</DialogFooter>
			</DialogContent>
		</Dialog>
	);
};

export default DuplicateRuleDialog;
