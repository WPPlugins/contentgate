import React, { useLayoutEffect, useState } from "react";
import { __ } from "@wordpress/i18n";
import { ArrowUpRight, Crown } from "lucide-react";
import {
	DropdownMenu as RadixDropdownMenu,
	DropdownMenuContent,
	DropdownMenuGroup,
	DropdownMenuItem,
	DropdownMenuLabel,
	DropdownMenuTrigger,
} from "../../ui/DropdownMenu";
import { ConditionDropdownGroup, ConditionOption } from "../../../types";
import {
	getLockedGroupLabel,
	getUpgradeHint,
	getUpgradeUrl,
	handleUpgradeClick,
	isProUnlicensed,
	requestLicense,
} from "../../../utils/locked-pro-options";

type GroupedDropdownProps = {
	trigger: React.ReactNode;
	options: ConditionDropdownGroup[];
	grouped?: true;
	onSelect: (value: ConditionOption) => void;
	selectedValue?: string;
	align?: "center" | "start" | "end";
	open?: boolean;
	onOpenChange?: (open: boolean) => void;
	matchTriggerWidth?: boolean;
};

type UngroupedDropdownProps = {
	trigger: React.ReactNode;
	options: (ConditionOption | { value: string; label: string })[];
	grouped?: false;
	onSelect: (
		value: ConditionOption | { value: string; label: string },
	) => void;
	selectedValue?: string;
	align?: "center" | "start" | "end";
	open?: boolean;
	onOpenChange?: (open: boolean) => void;
	matchTriggerWidth?: boolean;
};

type Props = GroupedDropdownProps | UngroupedDropdownProps;

const DropdownMenu = ({
	trigger,
	options,
	grouped = false,
	onSelect,
	selectedValue,
	align = "center",
	open,
	onOpenChange,
	matchTriggerWidth = false,
}: Props) => {
	// The fixed ContentGate header (z-index 99999) covers a menu that flips up behind it, so keep menus below it.
	const [headerBottom, setHeaderBottom] = useState(0);
	const measureHeader = () =>
		setHeaderBottom(
			document
				.querySelector(".contentgate-main-header")
				?.getBoundingClientRect().bottom ?? 0,
		);

	// On mount too, so the first open already avoids the header.
	useLayoutEffect(() => {
		measureHeader();
	}, [open]);

	const handleOpenChange = (nextOpen: boolean) => {
		if (nextOpen) {
			measureHeader();
		}
		onOpenChange?.(nextOpen);
	};

	// Locked (Pro-only) options are shown for visibility only and can't be selected.
	const renderLockedItem = (option: ConditionOption) => (
		<DropdownMenuItem
			key={option.value}
			aria-disabled="true"
			onSelect={(event) => {
				// Unlicensed Pro asks for the license; free keeps the menu open and does nothing.
				if (isProUnlicensed()) {
					requestLicense();
					return;
				}
				event.preventDefault();
			}}
			style={{
				fontFamily: "Inter, sans-serif",
			}}
			className={`px-[10px] py-2 rounded-[4px] cursor-default text-[#6B7280] ${matchTriggerWidth ? "" : "min-w-[150px]"}`}
		>
			{option.label}
			<span className="sr-only">
				{" "}
				{__("(Pro feature)", "contentgate")}
			</span>
		</DropdownMenuItem>
	);

	const renderMenuItem = (option: ConditionOption) => {
		if (option.locked) {
			return renderLockedItem(option);
		}

		return (
			<DropdownMenuItem
				key={option.value}
				onSelect={() => onSelect(option)}
				disabled={option.disabled}
				style={{
					fontFamily: "Inter, sans-serif",
				}}
				className={`px-[10px] py-2 rounded-[4px] ${matchTriggerWidth ? "" : "min-w-[150px]"}
					data-[disabled]:cursor-not-allowed
					data-[disabled]:opacity-50
					data-[disabled]:pointer-events-auto
					${
						option.disabled
							? ""
							: selectedValue === option.value
								? "!bg-[#f4f4f4] !text-primary"
								: "hover:!bg-[#f9fafb] hover:!text-primary cursor-pointer"
					}
				`}
			>
				{option.label}
			</DropdownMenuItem>
		);
	};

	/**
	 * Boxed section listing the Pro-only options. The header is the only place
	 * with the crown icon, and it links to the pricing page.
	 */
	const renderProSection = (label: string, items: ConditionOption[]) => (
		<DropdownMenuGroup className="contentgate-more-in-pro-box mt-1 rounded-[4px] border border-[#FED7AA] bg-[#FFFBF5] p-1">
			<DropdownMenuItem asChild>
				<a
					href={getUpgradeUrl()}
					target="_blank"
					rel="noopener noreferrer"
					onClick={handleUpgradeClick}
					className="contentgate-more-in-pro-link px-[10px] py-2 rounded-[4px] flex items-center gap-2 font-medium cursor-pointer hover:!bg-[#FFF3E6] hover:!text-primary"
					style={{
						fontFamily: "Inter, sans-serif",
					}}
				>
					<Crown
						size={14}
						className="text-[#ff8c39]"
						aria-hidden="true"
					/>
					{label}
					{!isProUnlicensed() && (
						<ArrowUpRight size={14} aria-hidden="true" />
					)}
					<span className="sr-only">{getUpgradeHint()}</span>
				</a>
			</DropdownMenuItem>
			{items.map(renderMenuItem)}
		</DropdownMenuGroup>
	);

	const renderPlainGroup = (group: ConditionDropdownGroup) => (
		<DropdownMenuGroup>
			<DropdownMenuLabel
				className="px-[10px] py-2"
				style={{
					fontFamily: "Inter, sans-serif",
				}}
			>
				{group.group}
			</DropdownMenuLabel>
			{group.options.map(renderMenuItem)}
		</DropdownMenuGroup>
	);

	const renderFlatOptions = () => {
		const flatOptions = options as ConditionOption[];
		const freeOptions = flatOptions.filter((option) => !option.locked);
		const lockedOptions = flatOptions.filter((option) => option.locked);

		return (
			<>
				{freeOptions.map(renderMenuItem)}
				{lockedOptions.length > 0 &&
					renderProSection(getLockedGroupLabel(), lockedOptions)}
			</>
		);
	};

	return (
		<RadixDropdownMenu
			open={open}
			onOpenChange={handleOpenChange}
			modal={false}
		>
			<DropdownMenuTrigger asChild>{trigger}</DropdownMenuTrigger>
			<DropdownMenuContent
				style={{
					zIndex: 9999,
					// Fit the space Radix measured (below the header) and scroll the rest, instead of overflowing.
					maxHeight: "var(--radix-dropdown-menu-content-available-height)",
					overflowY: "auto",
					...(matchTriggerWidth && {
						minWidth: "unset",
						width: "var(--radix-dropdown-menu-trigger-width)",
					}),
				}}
				className="rounded-[4px] p-2"
				align={align}
				collisionPadding={{ top: headerBottom }}
			>
				{grouped
					? (options as ConditionDropdownGroup[]).map(
							(group, index) =>
								group.isPro ? (
									<React.Fragment key={index}>
										{renderProSection(
											group.group,
											group.options,
										)}
									</React.Fragment>
								) : (
									<React.Fragment key={index}>
										{renderPlainGroup(group)}
									</React.Fragment>
								),
						)
					: renderFlatOptions()}
			</DropdownMenuContent>
		</RadixDropdownMenu>
	);
};

export default DropdownMenu;
