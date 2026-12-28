#!/usr/bin/env python3
"""
Agente ligero de monitoreo para Supercomputos (Linux)
Ejecutar: python3 agent-supercomputo.py
"""
import json
import subprocess
from http.server import BaseHTTPRequestHandler, HTTPServer

PORT = 9100


def get_physical_disks_count():
    try:
        out = subprocess.check_output(["lsblk", "-d", "-n", "-o", "TYPE"], text=True)
        return sum(1 for line in out.splitlines() if line.strip() == "disk")
    except Exception:
        return 1


def get_disks():
    disks = []
    try:
        out = subprocess.check_output(
            ["df", "-BG", "-x", "tmpfs", "-x", "devtmpfs", "-x", "squashfs", "--output=source,target,size,used,avail,pcent"],
            text=True,
        )
        for line in out.splitlines()[1:]:
            parts = line.split()
            if len(parts) >= 6 and parts[0].startswith("/dev/"):
                total = float(parts[2].rstrip("G"))
                used = float(parts[3].rstrip("G"))
                free = float(parts[4].rstrip("G"))
                pct = float(parts[5].rstrip("%"))
                disks.append({
                    "drive": parts[1],
                    "label": parts[0],
                    "total_gb": round(total, 2),
                    "used_gb": round(used, 2),
                    "free_gb": round(free, 2),
                    "percent": pct,
                    "health": "Saludable",
                    "temp_c": None,
                })
    except Exception:
        pass
    return disks


def get_ram():
    meminfo = {}
    try:
        with open("/proc/meminfo", "r") as f:
            for line in f:
                key, val = line.split(":", 1)
                meminfo[key.strip()] = int(val.strip().split()[0])
        total_gb = round(meminfo.get("MemTotal", 0) / (1024 * 1024), 2)
        avail_gb = round(meminfo.get("MemAvailable", 0) / (1024 * 1024), 2)
        used_gb = round(total_gb - avail_gb, 2)
        return total_gb, used_gb
    except Exception:
        return 0.0, 0.0


def get_processes():
    procs = []
    try:
        out = subprocess.check_output(
            ["ps", "-eo", "pid,comm,pcpu,rss,user", "--sort=-rss"],
            text=True,
        )
        for line in out.splitlines()[1:11]:
            parts = line.split(None, 4)
            if len(parts) == 5:
                procs.append({
                    "pid": int(parts[0]),
                    "name": parts[1],
                    "cpu": float(parts[2]),
                    "ram_mb": round(int(parts[3]) / 1024, 0),
                    "user": parts[4],
                })
    except Exception:
        pass
    return procs


def has_xrdp_connection():
    try:
        out = subprocess.check_output(["ss", "-tn", "state", "established", "( sport = :3389 )"], text=True)
        return len(out.splitlines()) > 1
    except Exception:
        return False


def get_active_users():
    users = []
    xrdp_active = has_xrdp_connection()
    try:
        out = subprocess.check_output(["who"], text=True)
        for line in out.splitlines():
            parts = line.split()
            if len(parts) >= 2:
                session_name = f"rdp ({parts[1]})" if xrdp_active else parts[1]
                users.append({
                    "username": parts[0],
                    "session": session_name,
                    "state": "Activo",
                    "idle_time": "0m",
                })
    except Exception:
        pass
    return users


def get_hardware_specs():
    cpu_info = None
    gpu_info = None
    ram_type = None
    try:
        cores = subprocess.check_output(["nproc"], text=True).strip()
        with open("/proc/cpuinfo", "r") as f:
            for line in f:
                if "model name" in line:
                    model = line.split(":", 1)[1].strip()
                    cpu_info = f"{model} ({cores} núcleos)"
                    break
    except Exception:
        pass

    try:
        out = subprocess.check_output(
            ["nvidia-smi", "--query-gpu=name,memory.total", "--format=csv,noheader,nounits"],
            text=True,
        ).strip()
        if out:
            name, mem_mb = out.splitlines()[0].split(",")
            vram_gb = round(float(mem_mb.strip()) / 1024)
            gpu_info = f"{name.strip()} ({vram_gb} GB)"
    except Exception:
        try:
            out = subprocess.check_output(["lspci"], text=True)
            for line in out.splitlines():
                if "VGA compatible controller" in line or "3D controller" in line:
                    gpu_info = line.split(":", 2)[-1].strip()
                    break
        except Exception:
            pass

    try:
        out = subprocess.check_output(["dmidecode", "-t", "memory"], text=True, stderr=subprocess.DEVNULL)
        for line in out.splitlines():
            if "Type:" in line and "DDR" in line:
                ram_type = line.split(":", 1)[1].strip()
                break
    except Exception:
        pass

    return cpu_info, gpu_info, ram_type


class MetricsHandler(BaseHTTPRequestHandler):
    def do_GET(self):
        if self.path == "/metrics":
            ram_total, ram_used = get_ram()
            cpu_info, gpu_info, ram_type = get_hardware_specs()
            payload = json.dumps({
                "physical_disks_count": get_physical_disks_count(),
                "cpu_info": cpu_info,
                "gpu_info": gpu_info,
                "ram_type": ram_type,
                "disks": get_disks(),
                "ram_total_gb": ram_total,
                "ram_used_gb": ram_used,
                "processes": get_processes(),
                "active_users": get_active_users(),
            }).encode("utf-8")
            self.send_response(200)
            self.send_header("Content-Type", "application/json")
            self.send_header("Content-Length", str(len(payload)))
            self.end_headers()
            self.wfile.write(payload)
        else:
            self.send_response(404)
            self.end_headers()

    def log_message(self, format, *args):
        return


if __name__ == "__main__":
    print(f"Agente Supercomputo (Linux) escuchando en puerto {PORT}...")
    HTTPServer(("0.0.0.0", PORT), MetricsHandler).serve_forever()
