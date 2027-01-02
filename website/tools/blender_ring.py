"""Blender gold ring around the homepage portrait (2 Jan 2027).

  "C:/Program Files/Blender Foundation/Blender 5.3/blender.exe" -b --factory-startup \
      -P website/tools/blender_ring.py -- out.png 1000 256

Two metallic tori, ortho camera (ortho_scale 2.4, so the main tube sits at 1/1.2 of the half-width:
CSS puts it on the photo edge with inset:-10%), transparent film. Saved as home3d/img/ring-gold-{640,1000}.webp.
"""
import bpy, math, sys
argv = sys.argv[sys.argv.index("--")+1:]
out, R, samples = argv[0], int(argv[1]), int(argv[2])
bpy.ops.wm.read_factory_settings(use_empty=True)
sc = bpy.context.scene
# main ring + a thin inner bead line
bpy.ops.mesh.primitive_torus_add(major_radius=1.0, minor_radius=0.045, major_segments=256, minor_segments=48)
ring = bpy.context.object
bpy.ops.mesh.primitive_torus_add(major_radius=1.085, minor_radius=0.012, major_segments=256, minor_segments=24)
thin = bpy.context.object
for o in (ring, thin):
    for p in o.data.polygons: p.use_smooth = True
m = bpy.data.materials.new("gold"); m.use_nodes = True
b = m.node_tree.nodes["Principled BSDF"]
b.inputs["Base Color"].default_value = (1.0, 0.76, 0.33, 1)
b.inputs["Metallic"].default_value = 1.0
b.inputs["Roughness"].default_value = 0.18
if "Anisotropic" in b.inputs: b.inputs["Anisotropic"].default_value = 0.5
ring.data.materials.append(m); thin.data.materials.append(m)
cam = bpy.data.objects.new("cam", bpy.data.cameras.new("cam")); sc.collection.objects.link(cam)
cam.data.type = "ORTHO"; cam.data.ortho_scale = 2.4
cam.location = (0, 0, 5); sc.camera = cam
def area(name, loc, col, energy, size):
    L = bpy.data.lights.new(name, "AREA"); L.color = col; L.energy = energy; L.size = size
    o = bpy.data.objects.new(name, L); o.location = loc; sc.collection.objects.link(o)
    c = o.constraints.new("TRACK_TO"); c.target = ring; c.track_axis = "TRACK_NEGATIVE_Z"; c.up_axis = "UP_Y"
area("key", (-3, 3, 3), (1.0, 0.93, 0.8), 600, 2)
area("rim", (3, -2.5, 2), (1.0, 0.75, 0.55), 350, 1.5)
area("mag", (3, 3, 1.2), (1.0, 0.4, 0.75), 120, 2)
# environment gives the metal something to reflect: warm gradient
w = bpy.data.worlds.new("w"); sc.world = w; w.use_nodes = True
nt = w.node_tree; bg = nt.nodes["Background"]
grad = nt.nodes.new("ShaderNodeTexGradient"); ramp = nt.nodes.new("ShaderNodeValToRGB"); tc = nt.nodes.new("ShaderNodeTexCoord")
sep = nt.nodes.new("ShaderNodeMapping"); sep.inputs["Rotation"].default_value = (0, math.radians(90), 0)
nt.links.new(tc.outputs["Generated"], sep.inputs["Vector"]); nt.links.new(sep.outputs["Vector"], grad.inputs["Vector"])
nt.links.new(grad.outputs["Color"], ramp.inputs["Fac"]); nt.links.new(ramp.outputs["Color"], bg.inputs["Color"])
ramp.color_ramp.elements[0].color = (0.45, 0.26, 0.06, 1); ramp.color_ramp.elements[1].color = (1.0, 0.92, 0.78, 1)
bg.inputs["Strength"].default_value = 0.8
sc.render.film_transparent = True
sc.render.engine = "CYCLES"; sc.cycles.samples = samples; sc.cycles.use_denoising = True
try:
    prefs = bpy.context.preferences.addons["cycles"].preferences
    prefs.compute_device_type = "OPTIX"; prefs.get_devices()
    for d in prefs.devices: d.use = True
    sc.cycles.device = "GPU"
except Exception as e: print("gpu?", e)
sc.view_settings.view_transform = "Standard"
sc.render.resolution_x = sc.render.resolution_y = R; sc.render.resolution_percentage = 100
sc.render.image_settings.file_format = "PNG"; sc.render.image_settings.color_mode = "RGBA"; sc.render.filepath = out
bpy.ops.render.render(write_still=True)
