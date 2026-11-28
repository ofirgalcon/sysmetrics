#!/bin/bash

# sysmetrics controller
CTL="${BASEURL}index.php?/module/sysmetrics/"

# Get the scripts in the proper directories
"${CURL[@]}" "${CTL}get_script/sysmetrics" -o "${MUNKIPATH}preflight.d/sysmetrics"

# Check exit status of curl
if [ $? = 0 ]; then
	# Make executable
	chmod a+x "${MUNKIPATH}preflight.d/sysmetrics"

	# Set preference to include this file in the preflight check
	setreportpref "sysmetrics" "${CACHEPATH}sysmetrics.txt"

else
	echo "Failed to download all required components!"
	rm -f "${MUNKIPATH}preflight.d/sysmetrics"

	# Signal that we had an error
	ERR=1
fi
