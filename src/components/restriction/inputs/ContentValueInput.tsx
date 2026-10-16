import React from "react";
import WholeSiteDisplay from "./WholeSiteDisplay";
import MultiselectInput from "./MultiselectInput";
import { CustomURIInput, TaxonomyInput } from "../../../ProComponents";

type Props = {
	contentType: string;
	value: any;
	onChange: (newValue: any) => void;
};

const ContentValueInput = ({ contentType, value, onChange }: Props) => {
	if (contentType === "whole_site") {
		return <WholeSiteDisplay />;
	}

	if (contentType === "taxonomy") {
		return TaxonomyInput ? (
			<TaxonomyInput value={value} onChange={onChange} />
		) : null;
	}

	if (contentType === "custom_uri") {
		return CustomURIInput ? (
			<CustomURIInput value={value} onChange={onChange} />
		) : null;
	}

	return (
		<MultiselectInput
			contentType={contentType}
			value={value}
			onChange={onChange}
		/>
	);
};

export default ContentValueInput;
