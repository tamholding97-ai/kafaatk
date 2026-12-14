/// Shared sizing for the employee-directory grid.
///
/// Lives outside both widgets because the shimmer placeholder and the real
/// card grid must agree: if they compute different column counts, the layout
/// visibly jumps the moment loading finishes.
///
/// 220 is chosen so `ceil(width / extent)` still yields 2 columns on a phone
/// (~360-430px) while a 1200px viewport gets 6.
const double directoryCardExtent = 220;
