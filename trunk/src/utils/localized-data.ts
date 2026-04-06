// Get contentgate_localized_data object
export const getContentGateLocalizedData = () => {
	if (typeof window === "undefined") return null;
	return window.contentgate_localized_data ?? null;
};

// Get specific property from contentgate_localized_data
export const getContentGateData = (
	key: string,
	defaultValue: any | null = null,
) => {
	const data = getContentGateLocalizedData();
	if (!data) {
		if (process.env.NODE_ENV === "development") {
			console.warn(
				`ContentGate: contentgate_localized_data is not available. Make sure the script is properly enqueued.`,
			);
		}
		return defaultValue;
	}
	return data[key] !== undefined ? data[key] : defaultValue;
};

// Check if user has pro access
export const isProAccess = () => {
	const isPro = getContentGateData("is_pro", false);
	return isPro === true || isPro === "1" || isPro === 1;
};
