import React, { StrictMode } from "react";
import { createRoot } from "react-dom/client";
import App from "./App";
import "./styles/index.pcss";

const root = createRoot(document.getElementById("contentgate")!);
root.render(
	<StrictMode>
		<App />
	</StrictMode>,
);
