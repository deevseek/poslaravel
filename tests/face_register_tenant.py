#!/usr/bin/env python3
"""E2E for tenant-scoped face registration and 1:1 verification.

Run against a live face API with a clean FACE_EMBED_DIR so tenant B employee 11
does not already have embeddings:

    python3 tests/face_register_tenant.py \
        --image /path/to/lena.jpg \
        --other-image /path/to/messi.jpg

Expected:
  register tenant A employee 11 -> registered
  verify tenant A employee 11 -> matched
  verify tenant B employee 11 -> not_enrolled
  verify tenant A employee 11 with another face -> not_matched
"""

import argparse
import base64
import json
import sys
import urllib.error
import urllib.request


def post(base_url: str, path: str, payload: dict) -> tuple[int, dict]:
    body = json.dumps(payload).encode("utf-8")
    request = urllib.request.Request(
        base_url.rstrip("/") + path,
        data=body,
        headers={"Content-Type": "application/json"},
        method="POST",
    )
    try:
        with urllib.request.urlopen(request, timeout=120) as response:
            return response.status, json.loads(response.read().decode("utf-8") or "{}")
    except urllib.error.HTTPError as exc:
        raw = exc.read().decode("utf-8", "replace")
        try:
            return exc.code, json.loads(raw)
        except json.JSONDecodeError:
            return exc.code, {"raw": raw}


def data_uri(path: str) -> str:
    with open(path, "rb") as handle:
        return "data:image/jpeg;base64," + base64.b64encode(handle.read()).decode("ascii")


def check(name: str, condition: bool, detail: object) -> bool:
    if condition:
        print(f"PASS  {name}")
        return True
    print(f"FAIL  {name}: {detail}")
    return False


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--base-url", default="http://127.0.0.1:8001")
    parser.add_argument("--image", required=True, help="face image of the enrolled employee")
    parser.add_argument("--other-image", required=True, help="face image of a different person")
    parser.add_argument("--tenant-a", type=int, default=1)
    parser.add_argument("--tenant-b", type=int, default=2)
    parser.add_argument("--employee-id", type=int, default=11)
    args = parser.parse_args()

    image = data_uri(args.image)
    other = data_uri(args.other_image)
    results: list[bool] = []

    status, body = post(
        args.base_url,
        "/register-face-base64",
        {
            "tenant_id": args.tenant_a,
            "employee_id": args.employee_id,
            "user_id": args.employee_id,
            "image": image,
        },
    )
    results.append(
        check(
            "register tenant A employee 11",
            status == 200 and body.get("registered") is True,
            f"status={status} body={body}",
        )
    )

    status, body = post(
        args.base_url,
        "/verify-face-base64",
        {
            "tenant_id": args.tenant_a,
            "employee_id": args.employee_id,
            "image": image,
        },
    )
    results.append(
        check(
            "verify tenant A employee 11 matched",
            body.get("matched") is True,
            f"status={status} body={body}",
        )
    )

    status, body = post(
        args.base_url,
        "/verify-face-base64",
        {
            "tenant_id": args.tenant_b,
            "employee_id": args.employee_id,
            "image": image,
        },
    )
    results.append(
        check(
            "verify tenant B employee 11 not_enrolled",
            body.get("error") == "not_enrolled" and body.get("matched") is not True,
            f"status={status} body={body}",
        )
    )

    status, body = post(
        args.base_url,
        "/verify-face-base64",
        {
            "tenant_id": args.tenant_a,
            "employee_id": args.employee_id,
            "image": other,
        },
    )
    results.append(
        check(
            "verify tenant A employee 11 with another face not_matched",
            body.get("error") == "not_matched" and body.get("matched") is not True,
            f"status={status} body={body}",
        )
    )

    if all(results):
        print("E2E PASS: tenant isolation and 1:1 verification")
        return 0

    print("E2E FAIL")
    return 1


if __name__ == "__main__":
    sys.exit(main())