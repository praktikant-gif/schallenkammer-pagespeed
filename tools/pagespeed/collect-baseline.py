"""Export only numeric Lighthouse annotations and safe metadata from a completed B1 run."""
import csv
import json
import subprocess
import sys
from pathlib import Path

REPO = "praktikant-gif/schallenkammer-pagespeed"
def api(endpoint):
    return json.loads(subprocess.check_output(["gh", "api", f"repos/{REPO}/{endpoint}"]))

run_id = int(sys.argv[1])
run = api(f"actions/runs/{run_id}")
if run["name"] != "Lighthouse B1 nach OpenSearch-Reparatur" or run["head_branch"] != "pagespeed-deploy":
    raise ValueError("Unexpected workflow or branch")
jobs = api(f"actions/runs/{run_id}/jobs?per_page=100")["jobs"]
rows = []
for job in jobs:
    if job["conclusion"] != "success":
        continue
    results = [
        json.loads(entry["message"][2:])
        for entry in api(f"check-runs/{job['id']}/annotations")
        if entry["message"].startswith("B1[")
    ]
    if len(results) != 6:
        raise ValueError(f"Incomplete successful job {job['id']}")
    for path, profile, number, utc, tool, chrome, *metrics in results:
        if len(metrics) == 22:
            metrics[-1:-1] = [None, None]
        if len(metrics) != 24:
            raise ValueError("Unexpected audit schema")
        rows.append(["B1", run["head_sha"], utc, path, profile, number,
                     tool, chrome, "warmup-fpc-unknown", *metrics])
header = subprocess.check_output(["git", "show", f"{run['head_sha']}:docs/pagespeed-report/measurements/results.csv"], text=True).splitlines()[0].split(",")
with open(sys.argv[2], "w", newline="", encoding="utf-8") as output:
    writer = csv.writer(output, lineterminator="\n")
    writer.writerow(header)
    writer.writerows(sorted(rows, key=lambda row: (row[3], row[4], row[5])))
print(f"{len(rows)} measurements from successful jobs")
