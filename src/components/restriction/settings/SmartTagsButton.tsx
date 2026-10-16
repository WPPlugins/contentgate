import React, { useEffect, useRef, useState } from "react";
import { getContentGateData } from "../../../utils/localized-data";
import { __ } from "@wordpress/i18n";
import DropdownMenu from "../dropdowns/DropdownMenu";

type Props = {
	editorId: string;
	onTagInsert: (tag: string) => void;
	smartTags?: Record<string, string>;
};

const SmartTagsButton = ({ editorId, onTagInsert, smartTags }: Props) => {
	const fallbackTags: Record<string, string> = getContentGateData(
		"smart_tags",
		{},
	);

	const smartTagsList = smartTags ?? fallbackTags;

	const handleTagSelect = (option: { value: string; label: string }) => {
		if (onTagInsert) {
			onTagInsert(option.value);
		} else {
			if (window.tinymce && window.tinymce.get(editorId)) {
				const editor = window.tinymce.get(editorId);
				if (editor) {
					editor.execCommand("mceInsertContent", false, option.value);
					editor.save();
				}
			}
		}
	};

	const getSmartTagsOptions = () => {
		const newTagsList = Object.entries(smartTagsList).map(
			([key, value]) => ({
				value: key,
				label: value,
			}),
		);
		return newTagsList;
	};

	return (
		<DropdownMenu
			trigger={
				<button
					type="button"
					id={`contentgate-smart-tags-selector-${editorId}`}
					className="flex gap-1 items-center hover:text-primary"
				>
					<svg
						xmlns="http://www.w3.org/2000/svg"
						width="16"
						height="16"
						viewBox="0 0 16 16"
						fill="none"
					>
						<path
							d="M10 3.33203L14.2 7.53203C14.3492 7.68068 14.4675 7.85731 14.5483 8.05179C14.629 8.24627 14.6706 8.45478 14.6706 8.66536C14.6706 8.87595 14.629 9.08446 14.5483 9.27894C14.4675 9.47342 14.3492 9.65005 14.2 9.7987L11.3333 12.6654"
							stroke="currentColor"
							strokeWidth="1.33333"
							strokeLinecap="round"
							strokeLinejoin="round"
						/>
						<path
							d="M6.39132 3.7227C6.14133 3.47263 5.80224 3.33211 5.44865 3.33203H2.00065C1.82384 3.33203 1.65427 3.40227 1.52925 3.52729C1.40422 3.65232 1.33398 3.82189 1.33398 3.9987V7.4467C1.33406 7.80029 1.47459 8.13938 1.72465 8.38937L5.52732 12.192C5.83033 12.4931 6.24015 12.6621 6.66732 12.6621C7.09449 12.6621 7.50431 12.4931 7.80732 12.192L10.194 9.80537C10.4951 9.50236 10.6641 9.09253 10.6641 8.66537C10.6641 8.2382 10.4951 7.82837 10.194 7.52537L6.39132 3.7227Z"
							stroke="currentColor"
							strokeWidth="1.33333"
							strokeLinecap="round"
							strokeLinejoin="round"
						/>
						<path
							d="M4.33333 6.66667C4.51743 6.66667 4.66667 6.51743 4.66667 6.33333C4.66667 6.14924 4.51743 6 4.33333 6C4.14924 6 4 6.14924 4 6.33333C4 6.51743 4.14924 6.66667 4.33333 6.66667Z"
							fill="currentColor"
							stroke="currentColor"
							strokeWidth="1.33333"
							strokeLinecap="round"
							strokeLinejoin="round"
						/>
					</svg>
					<span className="underline">
						{__("Add Smart Tags", "contentgate")}
					</span>
				</button>
			}
			options={getSmartTagsOptions()}
			grouped={false}
			onSelect={handleTagSelect}
		/>
	);
};

export default SmartTagsButton;
