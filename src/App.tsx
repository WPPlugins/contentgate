import React from "react";
import { RouterProvider } from "@tanstack/react-router";
import { router } from "./lib/router";

const App = () => {
	return (
		<>
			<RouterProvider router={router} />
		</>
	);
};

export default App;
