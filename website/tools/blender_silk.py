"""Blender satin backgrounds for /webinar/ (2 Jan 2027).

  "C:/Program Files/Blender Foundation/Blender 5.3/blender.exe" -b --factory-startup \
      -P website/tools/blender_silk.py -- dark  out.png 2400 1350 256
  (variant "light" = the cream satin behind the hero)

Procedural cloth (sine folds on a grid), Principled BSDF satin, gold + magenta area lights,
Cycles (OptiX on this PC). The PNGs were resized to 1920/960, given a faint grain against
banding and saved as img/silk-{plum,cream}-{1920,960}.webp.
"""
import bpy, math, sys, random
argv = sys.argv[sys.argv.index("--")+1:]
variant, out, W, H, samples = argv[0], argv[1], int(argv[2]), int(argv[3]), int(argv[4])
bpy.ops.wm.read_factory_settings(use_empty=True)
sc = bpy.context.scene
random.seed(7 if variant=="dark" else 11)
# silk cloth mesh
n = 360
bpy.ops.mesh.primitive_grid_add(x_subdivisions=n, y_subdivisions=n, size=12)
ob = bpy.context.object
me = ob.data
waves = [(random.uniform(1.1,2.6), random.uniform(0.5,1.2), random.uniform(0.08,0.22), random.uniform(0,6.28)) for _ in range(6)]
A = 0.55 if variant=="dark" else -0.45
ca, sa = math.cos(A), math.sin(A)
for v in me.vertices:
    x, y = v.co.x, v.co.y
    u = x*ca + y*sa; w = -x*sa + y*ca
    z = 0.38*math.sin(1.25*u + 1.1*math.sin(0.33*w) + 0.4)
    z += 0.16*math.sin(2.6*u + 1.7 + 0.7*math.sin(0.5*w + 1.0))
    z += 0.05*math.sin(5.3*u + 0.5*w)
    z += 0.5*math.exp(-((u-0.8)**2)/0.8)
    v.co.z = z
for p in me.polygons: p.use_smooth = True
m = bpy.data.materials.new("silk"); m.use_nodes = True
b = m.node_tree.nodes["Principled BSDF"]
if variant == "dark":
    base, sheen, rough = (0.16,0.012,0.13,1), (0.95,0.35,0.7,1), 0.17
else:
    base, sheen, rough = (1.0,0.88,0.68,1), (1.0,0.8,0.5,1), 0.22
b.inputs["Base Color"].default_value = base
b.inputs["Roughness"].default_value = rough
for k,v in (("Anisotropic",0.35),("Sheen Weight",0.25),("Specular IOR Level",0.6)):
    if k in b.inputs: b.inputs[k].default_value = v
if "Sheen Tint" in b.inputs: b.inputs["Sheen Tint"].default_value = sheen
me.materials.append(m)
# camera
cam = bpy.data.objects.new("cam", bpy.data.cameras.new("cam")); sc.collection.objects.link(cam)
cam.location = (0, -3.2, 8.5); cam.rotation_euler = (math.radians(22), 0, 0)
cam.data.lens = 42; sc.camera = cam
def area(name, loc, rot, col, energy, size):
    L = bpy.data.lights.new(name, "AREA"); L.color = col; L.energy = energy; L.size = size
    o = bpy.data.objects.new(name, L); o.location = loc; o.rotation_euler = [math.radians(a) for a in rot]
    sc.collection.objects.link(o)
if variant == "dark":
    area("gold", (-3.5, 8, 3.5), (-60, 0, 20), (1.0,0.72,0.32), 320, 6)
    area("mag",  (5, 7, 2.2),  (-70, 0, -30),  (1.0,0.18,0.58), 110, 5)
    area("top",  (0, 0, 8),    (0, 0, 0),    (0.55,0.2,0.6),   120, 10)
    world = (0.004,0.0,0.004)
else:
    area("sun",  (-7, 2, 4), (60, 0, -70), (1.0,0.82,0.55), 1700, 6)
    area("fill", (6, -2, 6), (40, 0, 60),  (1.0,0.82,0.9), 500, 8)
    world = (1.0,0.88,0.72)
w = bpy.data.worlds.new("w"); sc.world = w; w.use_nodes = True
w.node_tree.nodes["Background"].inputs[0].default_value = (*world,1)
w.node_tree.nodes["Background"].inputs[1].default_value = 0.4
sc.render.engine = "CYCLES"; sc.cycles.samples = samples; sc.cycles.use_denoising = True
try:
    prefs = bpy.context.preferences.addons["cycles"].preferences
    prefs.get_devices()
    for t in ("OPTIX","CUDA","HIP","ONEAPI"):
        try:
            prefs.compute_device_type = t; prefs.get_devices()
            if any(d.type==t for d in prefs.devices):
                for d in prefs.devices: d.use = True
                sc.cycles.device = "GPU"; print("GPU", t); break
        except Exception: pass
except Exception as e: print("gpu?", e)
sc.view_settings.view_transform = "AgX"; sc.view_settings.look = "AgX - Medium High Contrast" if variant=="dark" else "AgX - Punchy"
sc.render.resolution_x, sc.render.resolution_y = W, H; sc.render.resolution_percentage = 100
sc.render.image_settings.file_format = "PNG"; sc.render.filepath = out
bpy.ops.render.render(write_still=True)
