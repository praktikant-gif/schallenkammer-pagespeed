"""Aggregate sanitized Lighthouse CSV rows. No raw HTML or audit logs."""
import csv
import json
import math
import statistics
import sys
from collections import defaultdict
from pathlib import Path


def summarize(rows):
    groups = defaultdict(list)
    for row in rows:
        key = tuple(row[k] for k in ('series', 'commit', 'path', 'profile',
                                     'tool_version', 'chrome_version', 'cache'))
        groups[key].append(row)
    result = []
    for key, group in groups.items():
        if len({r['run'] for r in group}) != len(group):
            raise ValueError('Duplicate run')
        metrics = {}
        for name in list(group[0])[9:]:
            if name == 'lcp_tag':
                continue
            values = [float(r[name]) for r in group if r[name] != '']
            if not all(math.isfinite(x) and x >= 0 for x in values):
                raise ValueError(name)
            if values:
                metrics[name] = dict(n=len(values), minimum=min(values),
                                     maximum=max(values), median=statistics.median(values),
                                     mean=statistics.mean(values))
        scores = [float(r['score']) for r in group]
        if max(scores) > 100:
            raise ValueError('Invalid score')
        result.append(dict(group=key, n=len(group), metrics=metrics,
                           scoreThresholdMet=len(scores) >= 3 and min(scores) > 91))
    return result


if __name__ == '__main__':
    with Path(__file__).with_name('results.csv').open(encoding='utf-8') as stream:
        json.dump(summarize(csv.DictReader(stream)), sys.stdout, indent=2)
