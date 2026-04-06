import React, { useState } from "react";
import {
	Dialog,
	DialogClose,
	DialogContent,
	DialogDescription,
	DialogFooter,
	DialogHeader,
	DialogTitle,
} from "../../ui/Dialog";
import { CirclePlus, Trash2 } from "lucide-react";
import { __ } from "@wordpress/i18n";
import { Button } from "../../ui/Button";
import { Rule } from "../../../types";
import { deleteRule } from "../../../api/restriction.api";
import { toast } from "sonner";
import { errorToast, successToast } from "../ToastNotice";

type Props = {
	rule: Rule;
	open: boolean;
	onOpenChange: (open: boolean) => void;
	onDeleteSuccess?: () => void;
};

const DeleteRuleDialog = ({
	rule,
	open,
	onOpenChange,
	onDeleteSuccess,
}: Props) => {
	const [isDeleting, setIsDeleting] = useState(false);

	const handleDelete = async () => {
		if (!rule || !rule.id) {
			return;
		}

		setIsDeleting(true);

		try {
			const response = await deleteRule(rule.id, true);
			if (response.success) {
				successToast(
					__("Success!", "contentgate"),
					response.message ||
						__("Rule deleted successfully", "contentgate"),
				);
				onOpenChange(false);
				if (onDeleteSuccess) {
					onDeleteSuccess();
				}
			} else {
				errorToast(
					__("Error!", "contentgate"),
					response.message ||
						__("Failed to delete rule", "contentgate"),
				);
			}
		} catch (error) {
			errorToast(
				__("Error!", "contentgate"),
				(error as Error).message ||
					__("An error occurred", "contentgate"),
			);
		} finally {
			setIsDeleting(false);
		}
	};

	return (
		<Dialog open={open} onOpenChange={onOpenChange}>
			<DialogContent className="p-0 gap-5">
				<DialogHeader>
					<DialogTitle className="flex items-center px-5 py-[18px] border-b border-border">
						<Trash2
							className="inline mr-2 text-destructive-500"
							size={18}
						/>
						{__("Delete Content Rule", "contentgate")}
					</DialogTitle>
				</DialogHeader>
				<p className="contentgate-modal-message px-5 text-sm">
					{__(
						"Are you sure you want to delete this rule permanently?",
						"contentgate",
					)}
				</p>
				<DialogFooter className="bg-[#f4f4f4] mx-0 rounded-md">
					<DialogClose asChild className="flex-1 ">
						<Button
							type="button"
							size="lg"
							className="bg-white text-gray-600 py-[10px] sm:py-5 contentgate-no-toggle rounded-[4px]"
							disabled={isDeleting}
						>
							{__("Cancel", "contentgate")}
						</Button>
					</DialogClose>
					<Button
						type="button"
						className="flex-1 py-[10px] sm:py-5 contentgate-no-toggle rounded-[4px] bg-destructive-500"
						size="lg"
						onClick={handleDelete}
						disabled={isDeleting}
					>
						{isDeleting
							? __("Deleting...", "contentgate")
							: __("Delete", "contentgate")}
					</Button>
				</DialogFooter>
			</DialogContent>
		</Dialog>
	);
};

export default DeleteRuleDialog;
