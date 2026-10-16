import React, { useEffect, useRef, useState } from "react";
import {
	Copy,
	CopyPlus,
	Crown,
	EllipsisVertical,
	LoaderCircle,
	Pencil,
	Settings,
	SquarePen,
	Trash2,
	X,
} from "lucide-react";
import { Button } from "../../ui/Button";
import { Switch } from "../../ui/Switch";
import { __ } from "@wordpress/i18n";
import { Rule } from "../../../types";
import { toggleRuleStatus } from "../../../api/restriction.api";
import {
	DropdownMenu,
	DropdownMenuContent,
	DropdownMenuGroup,
	DropdownMenuItem,
	DropdownMenuTrigger,
} from "../../ui/DropdownMenu";
import DeleteRuleDialog from "./DeleteRuleDialog";
import DuplicateRuleDialog from "./DuplicateRuleDialog";
import { isProAccess } from "../../../utils/localized-data";
import {
	isProUnlicensed,
	requestLicense,
} from "../../../utils/locked-pro-options";
import { successToast } from "../ToastNotice";

type Props = {
	tab: string;
	setTab: React.Dispatch<React.SetStateAction<string>>;
	rule: Rule;
	isToggling: boolean;
	setIsToggling: React.Dispatch<React.SetStateAction<boolean>>;
	onRuleStatusUpdate?: (ruleId: number, enabled: boolean) => void;
	onRuleUpdate?: (updatedRule: Rule) => void;
	onRuleDelete?: (ruleId: number) => void;
	onRuleDuplicate?: () => void;
};

const RestrictionHeader = ({
	tab,
	setTab,
	rule,
	isToggling,
	setIsToggling,
	onRuleStatusUpdate,
	onRuleUpdate,
	onRuleDelete,
	onRuleDuplicate,
}: Props) => {
	const [isSaving, setIsSaving] = useState(false);
	const [isEditingTitle, setIsEditingTitle] = useState(false);
	const [editedTitle, setEditedTitle] = useState(rule.title || "");
	const [menuOpen, setMenuOpen] = useState(false);
	const [deleteOpen, setDeleteOpen] = useState(false);
	const [duplicateOpen, setDuplicateOpen] = useState(false);
	const titleInputRef = useRef<HTMLInputElement>(null);
	const titleContainerRef = useRef<HTMLDivElement>(null);

	const handleToggleStatus = async () => {
		if (isToggling || isSaving) {
			return;
		}
		const newStatus = !rule.enabled;
		setIsToggling(true);
		try {
			const response = await toggleRuleStatus(rule.id, newStatus);
			if (response.success) {
				if (onRuleStatusUpdate) {
					onRuleStatusUpdate(rule.id, newStatus);
				}
				successToast(
					__("Success!", "contentgate"),
					response.message ||
						__("Rule status updated", "contentgate"),
				);
			} else {
				console.error(
					response.message ||
						__("Failed to update rule status", "contentgate"),
				);
			}
		} catch (error: any) {
			console.error(
				(error as Error).message ||
					__("An error occurred", "contentgate"),
			);
		} finally {
			setIsToggling(false);
		}
	};

	// Update editedTitle when rule.title changes
	useEffect(() => {
		setEditedTitle(rule.title || "");
	}, [rule.title]);

	// Focus input when entering edit mode
	useEffect(() => {
		if (isEditingTitle && titleInputRef.current) {
			titleInputRef.current.focus();
		}
	}, [isEditingTitle]);

	useEffect(() => {
		const handleClickOutside = (event: MouseEvent) => {
			if (
				isEditingTitle &&
				titleContainerRef.current &&
				event.target instanceof Node &&
				!titleContainerRef.current.contains(event.target as Node)
			) {
				if (onRuleUpdate) {
					onRuleUpdate({
						...rule,
						title: editedTitle.trim() || rule.title,
					});
				}
				setIsEditingTitle(false);
			}
		};

		if (isEditingTitle) {
			document.addEventListener("mousedown", handleClickOutside);
		}

		return () => {
			document.removeEventListener("mousedown", handleClickOutside);
		};
	}, [isEditingTitle, editedTitle, rule, onRuleUpdate]);

	const handleEditTitle = (
		e: React.MouseEvent<HTMLButtonElement, MouseEvent>,
	) => {
		e.stopPropagation();
		setIsEditingTitle(true);
	};

	const handleCancelEdit = (
		e: React.MouseEvent<HTMLButtonElement, MouseEvent>,
	) => {
		e.stopPropagation();
		e.preventDefault();
		setEditedTitle(rule.title || "");
		setIsEditingTitle(false);
	};
	const handleTitleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
		setEditedTitle(e.target.value);
	};

	const handleTitleKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
		if (e.key === "Enter") {
			e.preventDefault();
			// Update rule object with new title but don't save to server
			if (onRuleUpdate) {
				onRuleUpdate({
					...rule,
					title: editedTitle.trim() || rule.title,
				});
			}
			setIsEditingTitle(false);
		} else if (e.key === "Escape") {
			setEditedTitle(rule.title || "");
			setIsEditingTitle(false);
		}
	};

	const handleDeleteSuccess = () => {
		if (onRuleDelete) {
			onRuleDelete(rule.id);
		}
	};

	const handleDuplicateSuccess = () => {
		if (onRuleDuplicate) {
			onRuleDuplicate();
		}
	};

	const getTextWidth = (text: string, font = "500 15px Inter") => {
		const canvas = document.createElement("canvas");
		const ctx = canvas.getContext("2d");
		if (!ctx) return text.length * 9;
		ctx.font = font;
		return ctx.measureText(text).width;
	};

	return (
		<div className="flex flex-wrap justify-between items-center flex-1 gap-3">
			<div className="flex flex-wrap gap-3 items-center">
				<div
					ref={titleContainerRef}
					className={`flex items-center gap-[6px] -space-x-px overflow-hidden border-b ${isEditingTitle ? " !border-primary" : "border-transparent"}`}
				>
					<input
						ref={titleInputRef}
						type="text"
						className={`truncate contentgate-no-toggle text-[15px] leading-6 !text-black-450 font-medium !shadow-none focus:!outline-none focus:!border-none !border-0 h-10 rounded-none !m-0 !p-0 `}
						value={editedTitle}
						onChange={handleTitleChange}
						onKeyDown={handleTitleKeyDown}
						onClick={(e) => e.stopPropagation()}
						disabled={!isEditingTitle}
						style={{
							width: `${getTextWidth(editedTitle)}px`,
							maxWidth: "min(300px, 40vw)",
						}}
					/>
					{isEditingTitle ? (
						<Button
							type="button"
							className={`contentgate-no-toggle h-10 border-0 p-0 bg-transparent text-destructive-500`}
							onClick={handleCancelEdit}
						>
							<X className="!w-[14px] !h-[14px]" />
						</Button>
					) : (
						<Button
							type="button"
							className={`contentgate-no-toggle h-10 border-0 p-0 bg-transparent text-[#929292]`}
							onClick={handleEditTitle}
						>
							<SquarePen className="!w-[14px] !h-[14px]" />
						</Button>
					)}
				</div>

				<span className="text-sm text-[#999]">|</span>
				<span className="text-[13px] leading-6 text-[#999]">
					{__("ID", "contentgate")}: {rule.id}
				</span>
				<span className="text-sm text-[#999]">|</span>
				<span className="text-[13px] leading-6 flex items-center gap-2">
					{__("Status", "contentgate")}:{" "}
					<Switch
						className="contentgate-no-toggle"
						checked={rule.enabled}
						onCheckedChange={handleToggleStatus}
						disabled={isToggling || isSaving}
					/>
					{isToggling && (
						<LoaderCircle className="animate-spin" size={16} />
					)}
				</span>
			</div>
			<div className="flex gap-2 items-center">
				{/* Shown in free too: its Settings tab previews Pro's options, locked. */}
				<div className="bg-[#F3F4F6] p-2 rounded contentgate-no-toggle">
					<Button
						size="sm"
						className={`${tab === "rule" ? "bg-white text-primary rounded" : "bg-transparent text-[#646970]"} border-none font-medium text-[13px] leading-6`}
						onClick={(e) => {
							e.stopPropagation();
							setTab("rule");
						}}
					>
						{__("Rule", "contentgate")}
					</Button>
					<Button
						size="sm"
						className={`${tab === "settings" ? "bg-white text-primary rounded" : "bg-transparent text-[#646970]"} border-none font-semibold text-[13px] leading-6`}
						onClick={(e) => {
							e.stopPropagation();
							setTab("settings");
						}}
					>
						{__("Settings", "contentgate")}
						{!isProAccess() && (
							<Crown
								size={12}
								className="text-[#ff8c39]"
								aria-label={__("Pro feature", "contentgate")}
							/>
						)}
					</Button>
				</div>
				<DropdownMenu
					open={menuOpen}
					onOpenChange={setMenuOpen}
					modal={false}
				>
					<DropdownMenuTrigger asChild>
						<button
							type="button"
							className="h-auto px-2 py-2 rounded-md bg-transparent text-[#7A7A7A] hover:bg-[#F3F4F6] focus:outline-none contentgate-no-toggle"
							aria-label={__("More options", "contentgate")}
						>
							<EllipsisVertical className="!h-5 !w-5" />
						</button>
					</DropdownMenuTrigger>
					<DropdownMenuContent
						style={{
							zIndex: 9999,
							fontFamily: "Inter, sans-serif",
						}}
						align="end"
						className="rounded-[4px] p-2 min-w-[150px] w-full"
					>
						{isProAccess() && (
							<DropdownMenuItem
								className="contentgate-no-toggle px-[10px] py-2 rounded-[4px] hover:bg-[#F4F4F4] gap-2 text-[#4B5563] font-medium cursor-pointer"
								onSelect={() => {
									setMenuOpen(true);
									setDuplicateOpen(true);
								}}
							>
								<CopyPlus />
								<span className=" flex-1 text-left">
									{__("Duplicate", "contentgate")}
								</span>
							</DropdownMenuItem>
						)}
						{!isProAccess() && (
							<DropdownMenuItem
								aria-disabled="true"
								className="contentgate-no-toggle contentgate-locked-duplicate px-[10px] py-2 rounded-[4px] gap-2 text-[#9CA3AF] font-medium cursor-default"
								onSelect={(event) => {
									// Unlicensed Pro asks for the license; free does nothing.
									if (isProUnlicensed()) {
										requestLicense();
										return;
									}
									event.preventDefault();
								}}
							>
								<CopyPlus />
								<span className=" flex-1 text-left">
									{__("Duplicate", "contentgate")}
								</span>
								<Crown
									size={12}
									className="text-[#ff8c39]"
									aria-hidden="true"
								/>
								<span className="sr-only">
									{__("(Pro feature)", "contentgate")}
								</span>
							</DropdownMenuItem>
						)}
						<DropdownMenuItem
							className="!text-destructive-500 hover:!bg-destructive-50 contentgate-no-toggle px-[10px] py-2 rounded-[4px] gap-2 font-medium cursor-pointer"
							onSelect={() => {
								setMenuOpen(true);
								setDeleteOpen(true);
							}}
						>
							<Trash2 />
							<span className=" flex-1 text-left">
								{__("Trash", "contentgate")}
							</span>
						</DropdownMenuItem>
					</DropdownMenuContent>
				</DropdownMenu>
				<DeleteRuleDialog
					rule={rule}
					open={deleteOpen}
					onOpenChange={setDeleteOpen}
					onDeleteSuccess={handleDeleteSuccess}
				/>
				<DuplicateRuleDialog
					rule={rule}
					open={duplicateOpen}
					onOpenChange={setDuplicateOpen}
					onDuplicateSuccess={handleDuplicateSuccess}
				/>
			</div>
		</div>
	);
};

export default RestrictionHeader;
